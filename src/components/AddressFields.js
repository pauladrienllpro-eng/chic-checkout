import { jsxs, Fragment, jsx } from "react/jsx-runtime";
import { useEffect } from "react";
import { addressLocale } from "../lib/address-locale.js";
import { getFieldPattern } from "../lib/validation.js";
import { __ } from "../lib/i18n.js";
import { fieldOrder, PROGRESSIVE_KEYS, fieldRule, displayLabel, INPUT_NAMES, fieldWidth } from "../lib/fields.js";
import { FieldError } from "./FieldError.js";
const AUTOCOMPLETE = {
  company: "organization",
  city: "address-level2",
  postcode: "postal-code",
  state: "address-level1"
};
function AddressFields({
  scope,
  form,
  errors,
  countries,
  onChange,
  clearError,
  progressive = false,
  collapsed = false,
  onExpand,
  address1Ref,
  customFields = {}
}) {
  const locale = addressLocale(form.country);
  useEffect(() => {
    if (form.state && (locale.state.hidden || locale.state.options && !(form.state in locale.state.options))) {
      onChange("state", "");
    }
  }, [form.country]);
  function renderField(key) {
    const rule = fieldRule(scope, key, form.country);
    if (!rule.visible) {
      return null;
    }
    const name = INPUT_NAMES[key];
    const errorId = `chic-${scope}-${name}-error`;
    const shared = {
      name,
      required: rule.required,
      value: form[key],
      autoComplete: AUTOCOMPLETE[key],
      "aria-invalid": Boolean(errors[name]),
      "aria-describedby": errors[name] ? errorId : void 0,
      onChange: (event) => {
        onChange(key, event.target.value);
        clearError(name);
      }
    };
    const options = key === "country" ? countries : key === "state" ? locale.state.options : null;
    return /* @__PURE__ */ jsxs("label", { "data-width": fieldWidth(scope, key, form.country), children: [
      displayLabel(key, rule),
      options ? /* @__PURE__ */ jsxs("select", { ...shared, children: [
        key === "state" && /* @__PURE__ */ jsx("option", { value: "", children: __("Choose…") }),
        Object.entries(options).map(([code, label]) => /* @__PURE__ */ jsx("option", { value: code, children: label }, code))
      ] }) : /* @__PURE__ */ jsx(
        "input",
        {
          ...shared,
          type: key === "phone" ? "tel" : void 0,
          ref: key === "address_1" ? address1Ref : void 0,
          pattern: key === "state" ? void 0 : getFieldPattern(),
          placeholder: rule.placeholder || void 0
        }
      ),
      /* @__PURE__ */ jsx(FieldError, { id: errorId, message: errors[name] })
    ] }, key);
  }
  const order = fieldOrder(scope, form.country, progressive, Object.keys(customFields)).filter(
    (key) => !collapsed || PROGRESSIVE_KEYS.includes(key)
  );
  return /* @__PURE__ */ jsxs(Fragment, { children: [
    order.map((key) => key in customFields ? customFields[key] : renderField(key)),
    collapsed && /* @__PURE__ */ jsx("button", { type: "button", className: "chic-shipping-manual-toggle", onClick: onExpand, children: __("Enter my address manually") })
  ] });
}
export {
  AddressFields
};
