import { __ } from "./i18n.js";
const DEFAULT_RULES = {
  minLength: 8,
  uppercase: false,
  lowercase: false,
  digit: false,
  special: false
};
const TESTS = {
  uppercase: /\p{Lu}/u,
  lowercase: /\p{Ll}/u,
  digit: /\p{N}/u,
  special: /[^\p{L}\p{N}]/u
};
function resolvePasswordRules(rules) {
  return { ...DEFAULT_RULES, ...rules ?? {} };
}
function checkPassword(password, rules) {
  const checks = [
    {
      key: "min_length",
      label: __("Au moins %d caractères").replace("%d", String(rules.minLength)),
      met: Array.from(password).length >= rules.minLength
    }
  ];
  const labels = {
    uppercase: __("Une majuscule"),
    lowercase: __("Une minuscule"),
    digit: __("Un chiffre"),
    special: __("Un caractère spécial (!, ?, #…)")
  };
  Object.keys(TESTS).forEach((key) => {
    if (rules[key]) {
      checks.push({ key, label: labels[key], met: TESTS[key].test(password) });
    }
  });
  return checks;
}
export {
  checkPassword,
  resolvePasswordRules
};
