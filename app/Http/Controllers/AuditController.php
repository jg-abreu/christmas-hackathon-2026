<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAuditRequest;
use App\Http\Requests\StorePointRequest;
use App\Models\Audit;
use App\Rules\NoPersonalData;
use App\Support\Checklist;
use App\Support\Neighborhood;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuditController extends Controller
{
    /** Two months: long enough to come back and finish the audit on the same phone. */
    private const KEY_COOKIE_MINUTES = 60 * 24 * 60;

    public function __construct(private readonly Checklist $checklist)
    {
    }

    // Audits are private: the home page lists none of them, so it can't
    // become a map of dark, empty streets.
    public function home(): View
    {
        return view('home');
    }

    public function create(Request $request): View|RedirectResponse
    {
        $previousId = $request->query('previous', '');
        abort_unless(is_string($previousId), 404);
        abort_if($previousId !== '' && ! Str::isUuid($previousId), 404);
        $previous = $previousId !== '' ? Audit::findOrFail($previousId) : null;
        if ($previous && (! $previous->isFinished() || $previous->is_demo)) {
            return redirect()->route('audits.show', $previous);
        }

        return view('audits.create', [
            'previous' => $previous,
            // Only the owner gets the walk type back: for a stranger it would say whether one person walks there alone.
            'ownsPrevious' => $previous !== null && $previous->acceptsKey($this->key($request, $previous)),
            // Suggestions for the neighborhood field: the ones already on the panel.
            'neighborhoods' => Audit::whereNotNull('published_at')->whereNotNull('neighborhood')
                ->distinct()->orderBy('neighborhood')->pluck('neighborhood'),
        ]);
    }

    public function store(StoreAuditRequest $request): RedirectResponse
    {
        $data = ['area_name' => $request->areaName()] + $request->safe()->except(['number_from', 'number_to']);
        // A new audit of a street already on the panel continues it, as "Refazer" would:
        // the panel keeps one row, marks keep their age and the report shows before and after.
        if (empty($data['previous_id']) && ! empty($data['neighborhood'])) {
            $data['previous_id'] = $this->latestOfStreet($data['area_name'], $data['neighborhood'])?->id;
        }
        [$audit, $key] = Audit::start($data);

        return redirect()->route('audits.show', $audit)
            ->with('editLink', $this->editLink($audit, $key))
            ->withCookie($this->keyCookie($request, $audit, $key));
    }

    private function latestOfStreet(string $area, string $neighborhood): ?Audit
    {
        $street = \App\Reports\Panel::streetKey($area);
        $continued = Audit::whereNotNull('previous_id')->pluck('previous_id')->flip();

        return Audit::where('neighborhood', $neighborhood)->whereNotNull('published_at')->where('is_demo', false)
            ->orderByDesc('walked_at')->get()
            ->first(fn (Audit $a) => ! $continued->has($a->id) && \App\Reports\Panel::streetKey($a->area_name) === $street);
    }

    /** The link the group shares among themselves: opening it on a phone grants edit access there. */
    public function openEditLink(Request $request, Audit $audit, string $key): RedirectResponse
    {
        abort_unless($audit->acceptsKey($key), 403);

        return redirect()->route('audits.show', $audit)->withCookie($this->keyCookie($request, $audit, $key));
    }

    public function show(Request $request, Audit $audit): View
    {
        $key = $this->key($request, $audit);
        $canEdit = $audit->acceptsKey($key);
        abort_if(! $canEdit && $audit->isWithdrawn(), 410);

        return view('audits.show', [
            'audit' => $audit->load('points'),
            'canEdit' => $canEdit,
            'editLink' => $canEdit ? (session('editLink') ?? $this->editLink($audit, $key)) : null,
            'checklist' => $this->checklist,
        ]);
    }

    public function addPoint(StorePointRequest $request, Audit $audit): RedirectResponse
    {
        $this->requireKey($request, $audit);
        if ($audit->isFinished()) {
            // Someone else in the group finished while this person was still
            // filling in: show what they wrote so it isn't simply gone.
            return $this->alreadyFinished($audit)->with('lost', $request->safe()->only(['category', 'severity', 'reference', 'note']));
        }
        $audit->addPoint($request->validated());

        return redirect(route('audits.show', $audit).'#mark')->with('saved', true);
    }

    public function removePoint(Request $request, Audit $audit, string $point): RedirectResponse
    {
        $this->requireKey($request, $audit);
        if ($audit->isFinished()) {
            return $this->alreadyFinished($audit);
        }
        $audit->removePoint($point);

        return redirect(route('audits.show', $audit).'#points')->with('removed', true);
    }

    /** Finishing locks the audit, so it goes through a confirmation page (works without JS). */
    public function confirmFinish(Request $request, Audit $audit): View|RedirectResponse
    {
        $this->requireKey($request, $audit);
        if ($audit->isFinished()) {
            return redirect()->route('audits.show', $audit);
        }

        return view('audits.finish', [
            'audit' => $audit->loadCount('points'),
            'checklist' => $this->checklist,
            'unmarked' => $this->unmarked($audit),
        ]);
    }

    public function finish(Request $request, Audit $audit): RedirectResponse
    {
        $this->requireKey($request, $audit);
        if ($audit->isFinished()) {
            return redirect()->route('audits.show', $audit);
        }

        // Items with a mark already have their status from the marks. The ones
        // nobody marked get a question, so an item nobody looked at isn't
        // mistaken for one the group found fine.
        $rules = [];
        $messages = [];
        foreach ($this->unmarked($audit) as $id => $rating) {
            $rules["ratings.$id"] = ['required', 'integer', 'in:0,1,2,3'];
            $messages["ratings.$id.required"] = 'Responda: '.$rating['question'];
            $messages["ratings.$id.integer"] = $messages["ratings.$id.in"] = 'Escolha uma das respostas.';
        }
        $ratings = $rules ? ($request->validate($rules, $messages)['ratings'] ?? []) : [];
        $audit->finish(array_map('intval', $ratings) ?: null);
        // Concluding is sending: the walk was done to reach the city. Audits from
        // before the neighborhood field still ask for one in the send box.
        if ($audit->neighborhood !== null && ! $audit->is_demo) {
            $audit->publish();
        }

        return redirect()->route('audits.report', $audit)->with('finished', true);
    }

    /**
     * The end-of-walk questions for the checklist items with no mark yet.
     *
     * @return array<string, array<string, mixed>>
     */
    private function unmarked(Audit $audit): array
    {
        $marked = $audit->points->pluck('category')->unique()->all();

        return array_diff_key($this->checklist->ratings(), array_flip($marked));
    }

    public function publish(Request $request, Audit $audit): RedirectResponse
    {
        $this->requireKey($request, $audit);
        abort_unless($audit->isFinished(), 409);
        // Audits from before the neighborhood field get one here, or they'd stay out of the panel.
        if ($audit->neighborhood === null) {
            $request->merge(['neighborhood' => Neighborhood::normalize(is_string($request->input('neighborhood')) ? $request->input('neighborhood') : null)]);
            $request->validate(
                ['neighborhood' => ['required', 'string', 'max:80', new NoPersonalData]],
                ['neighborhood.required' => 'Em que bairro fica? Por exemplo "Tijuca".'],
            );
            $audit->neighborhood = $request->input('neighborhood');
            $audit->save();
        }
        $audit->publish();

        // Back to where the button was: the audit page or its report.
        $back = url()->previous() === route('audits.report', $audit) ? route('audits.report', $audit) : route('audits.show', $audit);

        return redirect($back.'#send')->with('published', true);
    }

    public function unpublish(Request $request, Audit $audit): RedirectResponse
    {
        $this->requireKey($request, $audit);
        $audit->unpublish();

        $back = url()->previous() === route('audits.report', $audit) ? route('audits.report', $audit) : route('audits.show', $audit);

        return redirect($back.'#send')->with('unpublished', true);
    }

    /** A page left open (or reached with "back") after the audit was finished. */
    private function alreadyFinished(Audit $audit): RedirectResponse
    {
        return redirect()->route('audits.show', $audit)->with('closed', true);
    }

    private function requireKey(Request $request, Audit $audit): void
    {
        abort_unless($audit->acceptsKey($this->key($request, $audit)), 403);
    }

    private function key(Request $request, Audit $audit): ?string
    {
        return $request->cookie($this->cookieName($audit));
    }

    /**
     * The key lives in a cookie scoped to this audit's pages, so it doesn't
     * travel in every URL. SameSite=Lax plus Laravel's CSRF token block forms
     * posted from other sites.
     */
    private function keyCookie(Request $request, Audit $audit, string $key): \Symfony\Component\HttpFoundation\Cookie
    {
        return Cookie::make($this->cookieName($audit), $key, self::KEY_COOKIE_MINUTES,
            '/audits/'.$audit->id, null, $request->isSecure() || app()->isProduction(), true, false, 'lax');
    }

    private function cookieName(Audit $audit): string
    {
        return 'edit_'.$audit->id;
    }

    private function editLink(Audit $audit, string $key): string
    {
        return route('audits.edit-link', ['audit' => $audit, 'key' => $key]);
    }
}
