package dev.joaoabreu.auditoria.web;

import java.time.Duration;
import java.util.UUID;

import jakarta.servlet.http.Cookie;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;

import org.springframework.http.HttpHeaders;
import org.springframework.http.ResponseCookie;
import org.springframework.web.util.WebUtils;

/**
 * Keeps an audit's edit key in a cookie scoped to that audit's pages, so the
 * key doesn't have to travel in every URL. SameSite=Lax also blocks forms
 * posted from other sites.
 */
final class EditKeyCookie {

    private static final Duration MAX_AGE = Duration.ofDays(60);

    private EditKeyCookie() {
    }

    static String read(HttpServletRequest request, UUID auditId) {
        Cookie cookie = WebUtils.getCookie(request, name(auditId));
        return cookie == null ? null : cookie.getValue();
    }

    static void write(HttpServletRequest request, HttpServletResponse response, UUID auditId, String key) {
        ResponseCookie cookie = ResponseCookie.from(name(auditId), key)
                .path("/audits/" + auditId)
                .maxAge(MAX_AGE)
                .httpOnly(true)
                .secure(request.isSecure())
                .sameSite("Lax")
                .build();
        response.addHeader(HttpHeaders.SET_COOKIE, cookie.toString());
    }

    private static String name(UUID auditId) {
        return "edit-" + auditId;
    }
}
