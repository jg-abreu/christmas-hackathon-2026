package dev.joaoabreu.auditoria.audit;

import jakarta.validation.constraints.DecimalMax;
import jakarta.validation.constraints.DecimalMin;
import jakarta.validation.constraints.Max;
import jakarta.validation.constraints.Min;
import jakarta.validation.constraints.NotBlank;
import jakarta.validation.constraints.NotNull;
import jakarta.validation.constraints.Size;

public class PointForm {

    @NotBlank(message = "Escolha uma categoria")
    private String category;

    @NotNull(message = "Escolha a gravidade")
    @Min(1)
    @Max(3)
    private Integer severity = 2;

    @DecimalMin("-90")
    @DecimalMax("90")
    private Double latitude;

    @DecimalMin("-180")
    @DecimalMax("180")
    private Double longitude;

    @Size(max = 200, message = "No máximo 200 caracteres")
    @NoPersonalData
    private String reference;

    @Size(max = 500, message = "No máximo 500 caracteres")
    @NoPersonalData
    private String note;

    public boolean hasPlace() {
        return (latitude != null && longitude != null) || (reference != null && !reference.isBlank());
    }

    public String getCategory() {
        return category;
    }

    public void setCategory(String category) {
        this.category = category;
    }

    public Integer getSeverity() {
        return severity;
    }

    public void setSeverity(Integer severity) {
        this.severity = severity;
    }

    public Double getLatitude() {
        return latitude;
    }

    public void setLatitude(Double latitude) {
        this.latitude = latitude;
    }

    public Double getLongitude() {
        return longitude;
    }

    public void setLongitude(Double longitude) {
        this.longitude = longitude;
    }

    public String getReference() {
        return reference;
    }

    public void setReference(String reference) {
        this.reference = reference;
    }

    public String getNote() {
        return note;
    }

    public void setNote(String note) {
        this.note = note;
    }
}
