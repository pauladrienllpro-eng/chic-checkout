import { jsx } from "react/jsx-runtime";
function FieldError({ id, message }) {
  return message ? /* @__PURE__ */ jsx("p", { id, className: "chic-field-error", role: "alert", children: message }) : null;
}
function focusFirstError(root) {
  window.setTimeout(() => {
    root?.querySelector('[aria-invalid="true"]')?.focus();
  }, 0);
}
export {
  FieldError,
  focusFirstError
};
