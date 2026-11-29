import { jsxs, jsx, Fragment } from "react/jsx-runtime";
import { useState, useRef, useEffect } from "react";
import { validateForm } from "../lib/validation.js";
import { authApi } from "../lib/auth-api-client.js";
import { toSentenceCase } from "../lib/text.js";
import { ButtonSpinner } from "../components/ButtonSpinner.js";
import { __ } from "../lib/i18n.js";
import { useConfig } from "../lib/config.js";
import { trackLogin, trackSignUp } from "../lib/ga4.js";
import { useConsent } from "../lib/consent.js";
import { checkPassword, resolvePasswordRules } from "../lib/password-rules.js";
function EyeIcon({ open }) {
  return open ? /* @__PURE__ */ jsxs("svg", { viewBox: "0 0 24 24", width: "18", height: "18", fill: "none", "aria-hidden": "true", children: [
    /* @__PURE__ */ jsx(
      "path",
      {
        d: "M2 12s3.5-6.5 10-6.5S22 12 22 12s-3.5 6.5-10 6.5S2 12 2 12Z",
        stroke: "currentColor",
        strokeWidth: "1.5",
        strokeLinecap: "round",
        strokeLinejoin: "round"
      }
    ),
    /* @__PURE__ */ jsx("circle", { cx: "12", cy: "12", r: "2.5", stroke: "currentColor", strokeWidth: "1.5" })
  ] }) : /* @__PURE__ */ jsx("svg", { viewBox: "0 0 24 24", width: "18", height: "18", fill: "none", "aria-hidden": "true", children: /* @__PURE__ */ jsx(
    "path",
    {
      d: "M3 3l18 18M10.6 10.6a2.5 2.5 0 0 0 3.53 3.53M9.3 5.2A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a15.6 15.6 0 0 1-3.2 4.05M6.5 6.7C4 8.3 2 12 2 12s3.5 6.5 10 6.5c1.3 0 2.5-.24 3.6-.66",
      stroke: "currentColor",
      strokeWidth: "1.5",
      strokeLinecap: "round",
      strokeLinejoin: "round"
    }
  ) });
}
function LoginStep({
  introTitle,
  introText,
  socialLogins,
  socialGoogleClientId,
  socialAppleServicesId,
  guestCheckoutEnabled,
  registrationEnabled = true,
  guestFirst = false,
  noAccountText,
  ctaLabels,
  onComplete
}) {
  const config = useConfig();
  const [phase, setPhase] = useState("email");
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [confirmPassword, setConfirmPassword] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [errors, setErrors] = useState({});
  const [serverError, setServerError] = useState("");
  const [socialError, setSocialError] = useState("");
  const [appleSubmitting, setAppleSubmitting] = useState(false);
  const [resetState, setResetState] = useState("idle");
  const [resetError, setResetError] = useState("");
  useRef(null);
  const hasMarketingConsent = useConsent("marketing");
  useEffect(() => {
    {
      return;
    }
  }, [phase, socialLogins, socialGoogleClientId, hasMarketingConsent]);
  function resetToEmail() {
    setPhase("email");
    setPassword("");
    setConfirmPassword("");
    setServerError("");
    setErrors({});
    setResetState("idle");
    setResetError("");
  }
  async function handleForgotPassword() {
    if (resetState === "sending" || !email) {
      return;
    }
    setResetError("");
    setResetState("sending");
    try {
      const result = await authApi.lostPassword(email);
      if (result.success) {
        setResetState("sent");
        return;
      }
      setResetError(result.message || __("Impossible d'envoyer le lien pour le moment. Merci de réessayer."));
    } catch {
      setResetError(__("Impossible d'envoyer le lien pour le moment. Merci de réessayer."));
    }
    setResetState("idle");
  }
  async function handleEmailSubmit(event) {
    event.preventDefault();
    const formErrors = validateForm(event.currentTarget);
    setErrors(formErrors);
    if (Object.keys(formErrors).length > 0) {
      return;
    }
    setServerError("");
    {
      setPhase(registrationEnabled || guestCheckoutEnabled ? "choice" : "password");
      return;
    }
  }
  async function handlePasswordSubmit(event) {
    event.preventDefault();
    const formErrors = validateForm(event.currentTarget);
    setErrors(formErrors);
    if (Object.keys(formErrors).length > 0) {
      return;
    }
    setServerError("");
    setIsSubmitting(true);
    const result = await authApi.login(email, password);
    if (result.success) {
      trackLogin("password");
      window.location.reload();
      return;
    }
    setIsSubmitting(false);
    setServerError(result.message || __("Email ou mot de passe incorrect."));
  }
  async function handleRegisterSubmit(event) {
    event.preventDefault();
    const formErrors = validateForm(event.currentTarget);
    if (!formErrors.password && passwordChecks.some((check) => !check.met)) {
      formErrors.password = __("Votre mot de passe ne remplit pas encore toutes les conditions ci-dessous.");
    }
    if (password !== confirmPassword) {
      formErrors.confirmPassword = __("Les mots de passe ne correspondent pas.");
    }
    setErrors(formErrors);
    if (Object.keys(formErrors).length > 0) {
      return;
    }
    setServerError("");
    setIsSubmitting(true);
    const result = await authApi.register(email, password);
    if (result.success) {
      trackSignUp("password");
      window.location.reload();
      return;
    }
    setIsSubmitting(false);
    setServerError(result.message || __("Impossible de créer le compte."));
  }
  const passwordChecks = checkPassword(password, resolvePasswordRules(config.passwordRules));
  const emailChip = /* @__PURE__ */ jsxs("p", { className: "chic-login-email-chip", children: [
    email,
    /* @__PURE__ */ jsx("button", { type: "button", onClick: resetToEmail, children: __("Modifier") })
  ] });
  return /* @__PURE__ */ jsxs("div", { className: "chic-step", children: [
    /* @__PURE__ */ jsxs("div", { className: "chic-login-intro", children: [
      /* @__PURE__ */ jsx("h2", { children: introTitle }),
      /* @__PURE__ */ jsx("p", { children: introText })
    ] }),
    /* @__PURE__ */ jsxs("div", { className: "chic-login-body", children: [
      false,
      false,
      phase === "email" || phase === "checking" ? /* @__PURE__ */ jsxs("form", { onSubmit: handleEmailSubmit, className: "chic-login-form", noValidate: true, children: [
        /* @__PURE__ */ jsxs("label", { children: [
          __("Email"),
          /* @__PURE__ */ jsx(
            "input",
            {
              type: "email",
              name: "email",
              required: true,
              value: email,
              "aria-invalid": Boolean(errors.email),
              disabled: phase === "checking",
              onChange: (event) => {
                setEmail(event.target.value);
                if (errors.email) {
                  setErrors((current) => ({ ...current, email: "" }));
                }
              }
            }
          ),
          errors.email && /* @__PURE__ */ jsx("p", { className: "chic-field-error", children: errors.email })
        ] }),
        serverError && /* @__PURE__ */ jsx("p", { className: "chic-field-error", children: serverError }),
        /* @__PURE__ */ jsx("button", { type: "submit", disabled: phase === "checking", children: phase === "checking" ? /* @__PURE__ */ jsx(ButtonSpinner, { label: __("Vérification en cours") }) : toSentenceCase(ctaLabels.loginEmail) })
      ] }) : emailChip,
      phase === "password" && !registrationEnabled && !guestCheckoutEnabled && /* @__PURE__ */ jsx("p", { className: "chic-login-choice__text", children: noAccountText || __("Cette boutique réserve la commande aux clients qui ont déjà un compte.") }),
      phase === "password" && /* @__PURE__ */ jsxs("form", { onSubmit: handlePasswordSubmit, className: "chic-login-form", noValidate: true, children: [
        /* @__PURE__ */ jsxs("label", { children: [
          __("Mot de passe"),
          /* @__PURE__ */ jsxs("div", { className: "chic-password-field", children: [
            /* @__PURE__ */ jsx(
              "input",
              {
                type: showPassword ? "text" : "password",
                name: "password",
                autoComplete: "current-password",
                required: true,
                value: password,
                "aria-invalid": Boolean(errors.password),
                onChange: (event) => {
                  setPassword(event.target.value);
                  if (errors.password) {
                    setErrors((current) => ({ ...current, password: "" }));
                  }
                }
              }
            ),
            /* @__PURE__ */ jsx(
              "button",
              {
                type: "button",
                className: "chic-password-toggle",
                "aria-label": showPassword ? __("Masquer le mot de passe") : __("Afficher le mot de passe"),
                onClick: () => setShowPassword((value) => !value),
                children: /* @__PURE__ */ jsx(EyeIcon, { open: showPassword })
              }
            )
          ] }),
          errors.password && /* @__PURE__ */ jsx("p", { className: "chic-field-error", children: errors.password })
        ] }),
        serverError && /* @__PURE__ */ jsx("p", { className: "chic-field-error", children: serverError }),
        resetState === "sent" ? /* @__PURE__ */ jsx("p", { className: "chic-reset-sent", role: "status", children: __("Si un compte existe pour cet e-mail, un lien pour réinitialiser votre mot de passe vient de vous être envoyé.") }) : /* @__PURE__ */ jsx(
          "button",
          {
            type: "button",
            className: "chic-forgot-password",
            onClick: handleForgotPassword,
            disabled: resetState === "sending",
            "aria-busy": resetState === "sending",
            children: resetState === "sending" ? /* @__PURE__ */ jsxs(Fragment, { children: [
              /* @__PURE__ */ jsx("span", { className: "chic-spinner", "aria-hidden": "true" }),
              __("Envoi du lien…")
            ] }) : __("Mot de passe oublié ?")
          }
        ),
        resetError && /* @__PURE__ */ jsx("p", { className: "chic-field-error", children: resetError }),
        /* @__PURE__ */ jsx("button", { type: "submit", disabled: isSubmitting, children: isSubmitting ? /* @__PURE__ */ jsx(ButtonSpinner, { label: __("Connexion en cours") }) : toSentenceCase(ctaLabels.loginPassword) }),
        false
      ] }),
      phase === "choice" && /* @__PURE__ */ jsxs("div", { className: "chic-login-choice", children: [
        /* @__PURE__ */ jsxs(Fragment, { children: [
          /* @__PURE__ */ jsx("p", { className: "chic-login-choice__text", children: __("Comment souhaitez-vous continuer ?") }),
          /* @__PURE__ */ jsx("button", { type: "button", className: "chic-social-button", onClick: () => setPhase("password"), children: __("J'ai déjà un compte") })
        ] }),
        registrationEnabled && /* @__PURE__ */ jsx("button", { type: "button", className: "chic-social-button", onClick: () => setPhase("register"), children: __("Créer un compte") }),
        false,
        false,
        guestCheckoutEnabled && /* @__PURE__ */ jsx(
          "button",
          {
            type: "button",
            className: "chic-social-button",
            onClick: () => onComplete({ email, isAccount: false }),
            children: toSentenceCase(ctaLabels.loginGuest)
          }
        )
      ] }),
      phase === "register" && /* @__PURE__ */ jsxs("form", { onSubmit: handleRegisterSubmit, className: "chic-login-form", noValidate: true, children: [
        /* @__PURE__ */ jsxs("label", { children: [
          __("Mot de passe"),
          /* @__PURE__ */ jsxs("div", { className: "chic-password-field", children: [
            /* @__PURE__ */ jsx(
              "input",
              {
                type: showPassword ? "text" : "password",
                name: "password",
                autoComplete: "new-password",
                required: true,
                value: password,
                "aria-invalid": Boolean(errors.password),
                "aria-describedby": "chic-password-rules",
                onChange: (event) => {
                  setPassword(event.target.value);
                  if (errors.password) {
                    setErrors((current) => ({ ...current, password: "" }));
                  }
                }
              }
            ),
            /* @__PURE__ */ jsx(
              "button",
              {
                type: "button",
                className: "chic-password-toggle",
                "aria-label": showPassword ? __("Masquer le mot de passe") : __("Afficher le mot de passe"),
                onClick: () => setShowPassword((value) => !value),
                children: /* @__PURE__ */ jsx(EyeIcon, { open: showPassword })
              }
            )
          ] }),
          errors.password && /* @__PURE__ */ jsx("p", { className: "chic-field-error", children: errors.password }),
          /* @__PURE__ */ jsx("ul", { id: "chic-password-rules", className: "chic-password-rules", children: passwordChecks.map((check) => /* @__PURE__ */ jsxs("li", { className: check.met ? "is-met" : void 0, children: [
            check.label,
            check.met && /* @__PURE__ */ jsxs("span", { className: "chic-sr-only", children: [
              " ",
              __("(rempli)")
            ] })
          ] }, check.key)) })
        ] }),
        /* @__PURE__ */ jsxs("label", { children: [
          __("Confirmer le mot de passe"),
          /* @__PURE__ */ jsx(
            "input",
            {
              type: showPassword ? "text" : "password",
              name: "confirmPassword",
              autoComplete: "new-password",
              required: true,
              value: confirmPassword,
              "aria-invalid": Boolean(errors.confirmPassword),
              onChange: (event) => {
                setConfirmPassword(event.target.value);
                if (errors.confirmPassword) {
                  setErrors((current) => ({ ...current, confirmPassword: "" }));
                }
              }
            }
          ),
          errors.confirmPassword && /* @__PURE__ */ jsx("p", { className: "chic-field-error", children: errors.confirmPassword })
        ] }),
        serverError && /* @__PURE__ */ jsx("p", { className: "chic-field-error", children: serverError }),
        /* @__PURE__ */ jsx("button", { type: "submit", disabled: isSubmitting, children: isSubmitting ? /* @__PURE__ */ jsx(ButtonSpinner, { label: __("Création du compte en cours") }) : toSentenceCase(ctaLabels.loginRegister) })
      ] })
    ] })
  ] });
}
export {
  LoginStep
};
