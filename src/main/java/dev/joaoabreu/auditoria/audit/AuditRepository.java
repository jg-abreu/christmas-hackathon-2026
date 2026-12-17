package dev.joaoabreu.auditoria.audit;

import java.util.List;
import java.util.Optional;
import java.util.UUID;

import org.springframework.data.jpa.repository.EntityGraph;
import org.springframework.data.jpa.repository.JpaRepository;

public interface AuditRepository extends JpaRepository<Audit, UUID> {

    // Pages render outside the transaction (open-in-view is off), so the points come along.
    @Override
    @EntityGraph(attributePaths = "points")
    Optional<Audit> findById(UUID id);

    @EntityGraph(attributePaths = "points")
    List<Audit> findTop20ByOrderByCreatedAtDesc();
}
