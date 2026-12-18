const DOMAIN = "chic-checkout";
function textOverride(text) {
  {
    return void 0;
  }
}
function __(text) {
  const override = textOverride();
  if (override !== void 0) {
    return override;
  }
  return window.wp?.i18n?.__ ? window.wp.i18n.__(text, DOMAIN) : text;
}
function _x(text, context) {
  const override = textOverride();
  if (override !== void 0) {
    return override;
  }
  return window.wp?.i18n?._x ? window.wp.i18n._x(text, context, DOMAIN) : text;
}
function _n(single, plural, count) {
  if (window.wp?.i18n?._n) {
    return window.wp.i18n._n(single, plural, count, DOMAIN);
  }
  return count === 1 ? single : plural;
}
function sprintf(format, ...args) {
  if (window.wp?.i18n?.sprintf) {
    return window.wp.i18n.sprintf(format, ...args);
  }
  let next = 0;
  return format.replace(/%(?:(\d+)\$)?([sd%])/g, (match, position, type) => {
    if (type === "%") {
      return "%";
    }
    const value = args[position ? Number(position) - 1 : next++];
    return value === void 0 ? match : String(value);
  });
}
export {
  __,
  _n,
  _x,
  sprintf
};
