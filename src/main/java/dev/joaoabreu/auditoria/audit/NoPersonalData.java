package dev.joaoabreu.auditoria.audit;

import java.lang.annotation.ElementType;
import java.lang.annotation.Retention;
import java.lang.annotation.RetentionPolicy;
import java.lang.annotation.Target;

import jakarta.validation.Constraint;
import jakarta.validation.ConstraintValidator;
import jakarta.validation.ConstraintValidatorContext;
import jakarta.validation.Payload;

/** Rejects text that looks like a CPF, phone number, e-mail or car plate. */
@Target({ElementType.FIELD, ElementType.RECORD_COMPONENT})
@Retention(RetentionPolicy.RUNTIME)
@Constraint(validatedBy = NoPersonalData.Validator.class)
public @interface NoPersonalData {

    String message() default "Não escreva dados pessoais: descreva o lugar, não as pessoas.";

    Class<?>[] groups() default {};

    Class<? extends Payload>[] payload() default {};

    class Validator implements ConstraintValidator<NoPersonalData, String> {

        @Override
        public boolean isValid(String value, ConstraintValidatorContext context) {
            return PersonalDataDetector.check(value)
                    .map(reason -> {
                        context.disableDefaultConstraintViolation();
                        context.buildConstraintViolationWithTemplate(
                                        "Este texto " + reason
                                                + ". Não escreva dados pessoais: descreva o lugar, não as pessoas.")
                                .addConstraintViolation();
                        return false;
                    })
                    .orElse(true);
        }
    }
}
