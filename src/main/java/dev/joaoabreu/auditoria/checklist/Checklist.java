package dev.joaoabreu.auditoria.checklist;

import java.util.List;
import java.util.Map;
import java.util.NoSuchElementException;
import java.util.Optional;
import java.util.function.Function;
import java.util.stream.Collectors;

import org.springframework.boot.context.properties.ConfigurationProperties;

/**
 * The audit checklist, loaded from {@code checklist.yml}.
 * Each category is mapped to the body responsible for fixing it.
 */
@ConfigurationProperties("checklist")
public record Checklist(List<Body> bodies, List<Category> categories) {

    public record Body(String id, String name, String channel) {
    }

    public record Category(String id, String name, String question, String body, List<String> examples) {
    }

    public Checklist {
        if (bodies == null || bodies.isEmpty()) {
            throw new IllegalStateException("checklist.bodies is empty");
        }
        if (categories == null || categories.isEmpty()) {
            throw new IllegalStateException("checklist.categories is empty");
        }
        bodies = List.copyOf(bodies);
        categories = List.copyOf(categories);
        Map<String, Body> byId = index(bodies, Body::id);
        index(categories, Category::id);
        for (Category category : categories) {
            if (!byId.containsKey(category.body())) {
                throw new IllegalStateException(
                        "Category '%s' points to unknown body '%s'".formatted(category.id(), category.body()));
            }
        }
    }

    public Optional<Category> findCategory(String id) {
        return categories.stream().filter(c -> c.id().equals(id)).findFirst();
    }

    public Category category(String id) {
        return findCategory(id).orElseThrow(() -> new NoSuchElementException("Unknown category: " + id));
    }

    public Body bodyOf(Category category) {
        return bodies.stream()
                .filter(b -> b.id().equals(category.body()))
                .findFirst()
                .orElseThrow();
    }

    private static <T> Map<String, T> index(List<T> items, Function<T, String> id) {
        return items.stream().collect(Collectors.toMap(id, Function.identity(), (a, b) -> {
            throw new IllegalStateException("Duplicate id in checklist: " + id.apply(a));
        }));
    }
}
