package dev.joaoabreu.auditoria.report;

import java.time.format.DateTimeFormatter;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;

import dev.joaoabreu.auditoria.audit.Audit;
import dev.joaoabreu.auditoria.audit.Point;
import dev.joaoabreu.auditoria.checklist.Checklist;

/**
 * The formal request for one city body, listing the problems in the
 * categories it is responsible for. The group copies it and sends it
 * through the body's own channel; the app never sends anything.
 */
public record CityRequest(Checklist.Body body, List<Point> points, String text) {

    private static final DateTimeFormatter DATE = DateTimeFormatter.ofPattern("dd/MM/yyyy", Locale.of("pt", "BR"));
    private static final String[] SEVERITY = {"", "incomoda", "preocupa", "evito passar"};

    public static List<CityRequest> of(Audit audit, Checklist checklist) {
        Map<Checklist.Body, List<Point>> byBody = new LinkedHashMap<>();
        for (Checklist.Body body : checklist.bodies()) {
            byBody.put(body, new ArrayList<>());
        }
        for (Point point : audit.getPoints()) {
            checklist.findCategory(point.getCategory())
                    .ifPresent(category -> byBody.get(checklist.bodyOf(category)).add(point));
        }
        return byBody.entrySet().stream()
                .filter(e -> !e.getValue().isEmpty())
                .map(e -> new CityRequest(e.getKey(), List.copyOf(e.getValue()),
                        text(audit, e.getKey(), e.getValue(), checklist)))
                .toList();
    }

    private static String text(Audit audit, Checklist.Body body, List<Point> points, Checklist checklist) {
        StringBuilder out = new StringBuilder();
        out.append("Para: ").append(body.name()).append('\n');
        out.append("Assunto: Problemas de segurança no espaço público em ").append(audit.getAreaName())
                .append("\n\n");
        out.append("Em ").append(DATE.format(audit.getWalkedAt())).append(", ")
                .append(who(audit))
                .append(audit.isRoute() ? " registrou problemas de segurança noturna em " : " fez uma auditoria de segurança noturna em ")
                .append(audit.getAreaName())
                .append(", seguindo o método de auditoria de segurança das mulheres da ONU-Habitat e da ONU Mulheres. ")
                .append(points.size() == 1
                        ? "Encontramos 1 problema que depende deste órgão:"
                        : "Encontramos " + points.size() + " problemas que dependem deste órgão:")
                .append("\n\n");
        int n = 1;
        for (Point point : points) {
            out.append(n++).append(". ").append(checklist.category(point.getCategory()).name())
                    .append(" (gravidade ").append(point.getSeverity()).append(" de 3, ")
                    .append(SEVERITY[point.getSeverity()]).append("): ")
                    .append(place(point)).append('.');
            if (point.getNote() != null) {
                out.append(' ').append(point.getNote().strip());
                if (!point.getNote().strip().endsWith(".")) {
                    out.append('.');
                }
            }
            out.append('\n');
        }
        out.append("\nPedimos a avaliação e o reparo desses pontos. Vamos refazer a auditoria na mesma área ")
                .append("para acompanhar o resultado.\n");
        return out.toString();
    }

    private static String who(Audit audit) {
        if (audit.isRoute()) {
            return "uma pessoa que faz esse trajeto no dia a dia";
        }
        return audit.getParticipants() == 1 ? "uma pessoa"
                : "um grupo de " + audit.getParticipants() + " pessoas";
    }

    private static String place(Point point) {
        StringBuilder place = new StringBuilder();
        if (point.getReference() != null) {
            place.append(point.getReference());
        }
        if (point.hasCoordinates()) {
            if (!place.isEmpty()) {
                place.append(", ");
            }
            place.append(String.format(Locale.ROOT, "coordenadas %.5f, %.5f", point.getLatitude(), point.getLongitude()));
        }
        return place.toString();
    }
}
