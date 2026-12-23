import { __, sprintf } from "./i18n.js";
import { getConfig } from "./config.js";
import { addressLocale } from "./address-locale.js";
const INPUT_NAMES = {
  first_name: "firstName",
  last_name: "lastName",
  company: "company",
  country: "country",
  address_1: "address1",
  address_2: "address2",
  city: "city",
  postcode: "postcode",
  state: "state",
  phone: "phone"
};
const DEFAULT_ORDER = [
  "first_name",
  "last_name",
  "company",
  "address_1",
  "address_2",
  "city",
  "postcode",
  "country",
  "state",
  "phone"
];
const PROGRESSIVE_ORDER = [
  "first_name",
  "last_name",
  "company",
  "country",
  "address_1",
  "address_2",
  "city",
  "postcode",
  "state",
  "phone"
];
const PROGRESSIVE_KEYS = ["first_name", "last_name", "country", "address_1"];
const HALF_KEYS = ["first_name", "last_name", "city", "postcode"];
function stateBetween(scope, country) {
  const locale = addressLocale(country);
  const customOrder = false;
  return locale.stateBetween && !locale.state.hidden && !customOrder;
}
function fieldWidth(scope, key, country) {
  if (stateBetween(scope, country) && true && true && true) {
    if (key === "city") {
      return "full";
    }
    if (key === "state") {
      return "half";
    }
  }
  return HALF_KEYS.includes(key) ? "half" : "full";
}
function emptyAddress(country) {
  return {
    first_name: "",
    last_name: "",
    company: "",
    country,
    address_1: "",
    address_2: "",
    city: "",
    postcode: "",
    state: "",
    phone: ""
  };
}
function toAddressForm(address) {
  return {
    first_name: address.first_name,
    last_name: address.last_name,
    company: address.company ?? "",
    country: address.country,
    address_1: address.address_1,
    address_2: address.address_2,
    city: address.city,
    postcode: address.postcode,
    state: address.state ?? "",
    phone: address.phone
  };
}
function fromAddressForm(form, scope) {
  const { company, ...address } = form;
  return fieldRule(scope, "company", form.country).visible ? { ...address, company } : address;
}
function fieldsConfig() {
  return getConfig()?.checkoutFields;
}
function defaultLabel(key) {
  switch (key) {
    case "first_name":
      return __("First name");
    case "last_name":
      return __("Last name");
    case "company":
      return __("Company");
    case "country":
      return __("Country");
    case "address_1":
      return __("Address");
    case "address_2":
      return __("Address (line 2)");
    case "city":
      return __("City");
    case "postcode":
      return __("Postcode");
    case "state":
      return __("Region");
    default:
      return __("Phone");
  }
}
const DEFAULT_RULE = { visible: true, required: true, label: "", placeholder: "", enforced: false };
function fieldRule(scope, key, country) {
  const configured = fieldsConfig()?.[scope]?.[key];
  const base = configured ?? (key === "company" ? { ...DEFAULT_RULE, visible: false, required: false } : key === "address_2" ? { ...DEFAULT_RULE, required: false } : DEFAULT_RULE);
  if (key === "city" || key === "postcode" || key === "state") {
    const locale = addressLocale(country)[key];
    return { ...base, visible: !locale.hidden, required: locale.required && !locale.hidden, label: base.label || locale.label || defaultLabel(key) };
  }
  return { ...base, required: base.visible && base.required, label: base.label || defaultLabel(key) };
}
function displayLabel(key, rule) {
  return rule.required || key === "address_2" ? rule.label : sprintf(__("%s (optional)"), rule.label);
}
function emailField() {
  const email = fieldsConfig()?.email;
  return { label: email?.label || __("Email"), placeholder: email?.placeholder ?? "" };
}
function fieldOrder(scope, country, progressive, extra = []) {
  const natural = progressive ? PROGRESSIVE_ORDER : DEFAULT_ORDER;
  const custom = [];
  const known = [...natural, ...extra];
  const order = custom.length ? custom.filter((key) => known.includes(key)) : [...natural];
  known.forEach((key) => {
    if (!order.includes(key)) {
      order.push(key);
    }
  });
  const city = order.indexOf("city");
  const postcode = order.indexOf("postcode");
  if (Math.abs(city - postcode) === 1) {
    const first = Math.min(city, postcode);
    const pair = addressLocale(country).postcodeFirst ? ["postcode", "city"] : ["city", "postcode"];
    order.splice(first, 2, ...pair);
  }
  if (stateBetween(scope, country)) {
    order.splice(order.indexOf("state"), 1);
    order.splice(order.indexOf("city") + 1, 0, "state");
  }
  return order;
}
function missingFields(scope, form, keys) {
  const errors = {};
  (keys ?? DEFAULT_ORDER).forEach((key) => {
    if (fieldRule(scope, key, form.country).required && !form[key].trim()) {
      errors[INPUT_NAMES[key]] = __("This field is required.");
    }
  });
  return errors;
}
function missingEnforcedFields(scope, address) {
  const form = toAddressForm(address);
  const keys = DEFAULT_ORDER.filter((key) => fieldRule(scope, key, form.country).enforced);
  return missingFields(scope, form, keys);
}
function companyLine(scope, address) {
  return fieldRule(scope, "company", address.country).visible ? address.company ?? "" : "";
}
export {
  INPUT_NAMES,
  PROGRESSIVE_KEYS,
  companyLine,
  displayLabel,
  emailField,
  emptyAddress,
  fieldOrder,
  fieldRule,
  fieldWidth,
  fromAddressForm,
  missingEnforcedFields,
  missingFields,
  toAddressForm
};
