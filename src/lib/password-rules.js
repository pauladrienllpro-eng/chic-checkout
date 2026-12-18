import { sprintf, _n, __ } from "./i18n.js";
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
      label: sprintf(_n("At least %d character", "At least %d characters", rules.minLength), rules.minLength),
      met: Array.from(password).length >= rules.minLength
    }
  ];
  const labels = {
    uppercase: __("One uppercase letter"),
    lowercase: __("One lowercase letter"),
    digit: __("One number"),
    special: __("One special character (!, ?, #…)")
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
