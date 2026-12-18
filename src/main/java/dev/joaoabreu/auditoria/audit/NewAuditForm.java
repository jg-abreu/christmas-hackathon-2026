package dev.joaoabreu.auditoria.audit;

import java.time.LocalDateTime;
import java.util.UUID;

import jakarta.validation.constraints.Max;
import jakarta.validation.constraints.Min;
import jakarta.validation.constraints.NotBlank;
import jakarta.validation.constraints.NotNull;
import jakarta.validation.constraints.Size;

public class NewAuditForm {

    @NotBlank(message = "Dê um nome à área, por exemplo \"Rua Bela, da estação até a escola\"")
    @Size(max = 120, message = "No máximo 120 caracteres")
    @NoPersonalData
    private String areaName;

    @NotNull(message = "Quando é a caminhada?")
    private LocalDateTime walkedAt;

    @NotNull
    @Min(value = 1, message = "Pelo menos 1 pessoa")
    @Max(value = 50, message = "No máximo 50 pessoas")
    private Integer participants = 3;

    @NotNull(message = "Escolha como vai ser a caminhada")
    private WalkType walkType = WalkType.GROUP;

    private UUID previousId;

    public WalkType getWalkType() {
        return walkType;
    }

    public void setWalkType(WalkType walkType) {
        this.walkType = walkType;
    }

    public String getAreaName() {
        return areaName;
    }

    public void setAreaName(String areaName) {
        this.areaName = areaName;
    }

    public LocalDateTime getWalkedAt() {
        return walkedAt;
    }

    public void setWalkedAt(LocalDateTime walkedAt) {
        this.walkedAt = walkedAt;
    }

    public Integer getParticipants() {
        return participants;
    }

    public void setParticipants(Integer participants) {
        this.participants = participants;
    }

    public UUID getPreviousId() {
        return previousId;
    }

    public void setPreviousId(UUID previousId) {
        this.previousId = previousId;
    }
}
