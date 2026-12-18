import { jsxs, jsx } from "react/jsx-runtime";
import { useRef, useEffect } from "react";
import { createPortal } from "react-dom";
import { LoginStep } from "../../steps/LoginStep.js";
import { useSheetTransition, trapFocus, popinRoot } from "../../hooks/useSheetTransition.js";
import { requireConfig } from "../../lib/config.js";
import { __, _x } from "../../lib/i18n.js";
const EXPRESS_LOGIN_FLAG = "chic_express_login";
function LoginSheet({ open, reason, onClose }) {
  const { mounted, visible } = useSheetTransition(open);
  const panelRef = useRef(null);
  const closeRef = useRef(null);
  const login = requireConfig().login;
  useEffect(() => {
    if (visible) {
      closeRef.current?.focus({ preventScroll: true });
    }
  }, [visible]);
  if (!mounted || !login) {
    return null;
  }
  return createPortal(
    /* @__PURE__ */ jsxs(
      "div",
      {
        className: `chic-contact-popup chic-login-sheet ${visible ? "is-open" : ""}`,
        role: "dialog",
        "aria-modal": "true",
        "aria-label": _x("Sign in", "sign-in window title"),
        onKeyDown: (event) => {
          if (event.key === "Escape") {
            event.stopPropagation();
            onClose();
            return;
          }
          trapFocus(event, panelRef.current);
        },
        children: [
          /* @__PURE__ */ jsx("div", { className: "chic-contact-popup__backdrop", onClick: onClose }),
          /* @__PURE__ */ jsxs("div", { className: "chic-contact-popup__panel", ref: panelRef, children: [
            /* @__PURE__ */ jsx("span", { className: "chic-contact-popup__grabber", "aria-hidden": "true" }),
            /* @__PURE__ */ jsx("button", { ref: closeRef, type: "button", className: "chic-contact-popup__close chic-login-sheet__close", onClick: onClose, "aria-label": __("Close"), children: /* @__PURE__ */ jsx("svg", { viewBox: "0 0 24 24", width: "18", height: "18", fill: "none", "aria-hidden": "true", children: /* @__PURE__ */ jsx("path", { d: "M6 6l12 12M18 6 6 18", stroke: "currentColor", strokeWidth: "1.5", strokeLinecap: "round" }) }) }),
            /* @__PURE__ */ jsx(LoginBody, { reason, onClose })
          ] })
        ]
      }
    ),
    popinRoot()
  );
}
function LoginBody({ reason, onClose, onIntent }) {
  const login = requireConfig().login;
  if (!login) {
    return null;
  }
  const remember = () => {
    onIntent?.();
    if (reason !== "express") {
      return;
    }
    try {
      sessionStorage.setItem(EXPRESS_LOGIN_FLAG, "1");
    } catch {
    }
  };
  return /* @__PURE__ */ jsx(
    "div",
    {
      onSubmitCapture: remember,
      onClickCapture: (event) => {
      },
      children: /* @__PURE__ */ jsx("div", { className: "chic-login-sheet__body", children: /* @__PURE__ */ jsx(
        LoginStep,
        {
          introTitle: reason === "express" ? __("Sign in to pay") : login.introTitle,
          introText: reason === "express" ? __("This store requires an account to pay with Apple Pay or PayPal. Your cart is saved.") : __("Find your addresses and track your orders. Your cart is saved."),
          socialLogins: [],
          socialGoogleClientId: "",
          socialAppleServicesId: "",
          guestCheckoutEnabled: false,
          registrationEnabled: login.registrationEnabled,
          noAccountText: reason === "express" ? __("Express checkout is reserved for customers who already have an account. Check your email or use “Proceed to payment”.") : __("Account creation is not open on this store. Check your email."),
          ctaLabels: login.ctaLabels,
          onComplete: onClose
        }
      ) })
    }
  );
}
export {
  EXPRESS_LOGIN_FLAG,
  LoginBody,
  LoginSheet
};
