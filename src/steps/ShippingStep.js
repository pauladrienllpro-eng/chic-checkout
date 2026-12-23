import { jsxs, jsx } from "react/jsx-runtime";
import { useState, useRef, useEffect } from "react";
import { storeApi } from "../lib/store-api-client.js";
import { validateForm } from "../lib/validation.js";
import { emptyAddress, fromAddressForm, companyLine, missingFields, missingEnforcedFields, toAddressForm } from "../lib/fields.js";
import { loadGooglePlaces, parseAddressComponents } from "../lib/google-places.js";
import { useConsent } from "../lib/consent.js";
import { formatMoney } from "../lib/money.js";
import { ratePrice } from "../lib/taxes.js";
import { PriceLabel } from "../components/PriceLabel.js";
import { toSentenceCase } from "../lib/text.js";
import { useScrollIntoViewOnChange } from "../hooks/useScrollIntoViewOnChange.js";
import { ButtonSpinner } from "../components/ButtonSpinner.js";
import { fetchBoxtalParcelPointLabel } from "../lib/boxtal-connect.js";
import { fetchLaPosteParcelPointLabel } from "../lib/laposte-connect.js";
import { __, _x } from "../lib/i18n.js";
import { resolveDefaultCountry } from "../lib/country.js";
import { matchState, stateLabel } from "../lib/address-locale.js";
import { AddressFields } from "../components/AddressFields.js";
import { focusFirstError } from "../components/FieldError.js";
import { methodKey } from "../hooks/useCustomFields.js";
import { customFieldNodes } from "../components/CustomFields.js";
import { useConfig } from "../lib/config.js";
import { countBrowser } from "../lib/stats.js";
const BOXTAL_CONNECT_METHOD_ID = "boxtal_connect";
const LAPOSTE_METHOD_ID = "la_poste_pro_expeditions_woocommerce";
function parseParcelPointFromDom(container) {
  if (!container) {
    return null;
  }
  const name = container.querySelector('[class*="parcel-name"]')?.textContent?.trim();
  const rawAddress = container.querySelector('[class*="parcel-address"]')?.textContent?.trim();
  if (!name || !rawAddress) {
    return null;
  }
  const match = rawAddress.match(/^(.*?)\s+(\d{5}),\s*(.*?)(?:\s*\(.*\))?$/);
  if (!match) {
    return null;
  }
  const [, address, postcode, city] = match;
  return { name, address: address.trim(), postcode, city: city.trim() };
}
const COLLAPSED_KEYS = ["company", "address_2", "city", "postcode", "state", "phone"];
function InfoIcon() {
  return /* @__PURE__ */ jsxs("svg", { viewBox: "0 0 24 24", width: "16", height: "16", fill: "none", stroke: "currentColor", strokeWidth: "1.75", "aria-hidden": "true", children: [
    /* @__PURE__ */ jsx("circle", { cx: "12", cy: "12", r: "9.5" }),
    /* @__PURE__ */ jsx("line", { x1: "12", y1: "11", x2: "12", y2: "16.5" }),
    /* @__PURE__ */ jsx("circle", { cx: "12", cy: "7.75", r: "0.75", fill: "currentColor", stroke: "none" })
  ] });
}
function ShippingStep({
  customFields,
  stepName,
  cart,
  isAccount,
  progressiveForm,
  googlePlacesApiKey,
  shippingCountries,
  freeShippingLabel,
  infoBanner,
  ctaLabels,
  onRefreshCart,
  onComplete,
  onSelectRate
}) {
  const [form, setForm] = useState(
    () => emptyAddress(resolveDefaultCountry(cart?.shipping_address?.country, shippingCountries))
  );
  const [rateId, setRateId] = useState("");
  const [submitting, setSubmitting] = useState(false);
  const [errors, setErrors] = useState({});
  const [serverError, setServerError] = useState("");
  const [manualEntry, setManualEntry] = useState(false);
  const [expanded, setExpanded] = useState(!progressiveForm);
  const [subStep, setSubStep] = useState("address");
  const [confirmedAddress, setConfirmedAddress] = useState(null);
  const [updatingRate, setUpdatingRate] = useState(false);
  const [boxtalLabelHtml, setBoxtalLabelHtml] = useState("");
  const [laposteLabelHtml, setLaposteLabelHtml] = useState("");
  const address1InputRef = useRef(null);
  const stepRootRef = useRef(null);
  const addressFormRef = useRef(null);
  const boxtalLabelRef = useRef(null);
  const laposteLabelRef = useRef(null);
  const relayMapOpenRef = useRef(false);
  function onRelayLabelClick(event) {
    if (event.target.closest("a, button")) {
      relayMapOpenRef.current = true;
      countBrowser("relay_map_opened");
    }
  }
  useEffect(() => {
    const containers = [boxtalLabelRef.current, laposteLabelRef.current].filter((node) => node !== null);
    if (containers.length === 0) {
      return;
    }
    const observer = new MutationObserver(() => {
      if (relayMapOpenRef.current) {
        relayMapOpenRef.current = false;
        countBrowser("relay_point_changed");
      }
    });
    containers.forEach((node) => observer.observe(node, { childList: true, subtree: true, characterData: true }));
    return () => observer.disconnect();
  });
  useScrollIntoViewOnChange(stepRootRef, subStep);
  useScrollIntoViewOnChange(addressFormRef, manualEntry);
  const rates = cart?.shipping_rates[0]?.shipping_rates ?? [];
  const selectedRate = rates.find((rate) => rate.rate_id === rateId);
  const { integrations } = useConfig();
  const boxtalEnabled = integrations?.boxtal === true;
  const laposteEnabled = integrations?.laposte === true;
  const isBoxtalConnectSelected = boxtalEnabled && selectedRate?.method_id === BOXTAL_CONNECT_METHOD_ID;
  const isLaPosteSelected = laposteEnabled && selectedRate?.method_id === LAPOSTE_METHOD_ID;
  const hasMarketingConsent = useConsent("marketing");
  const savedAddress = isAccount && cart?.shipping_address?.address_1 ? cart.shipping_address : null;
  const useSavedAddress = Boolean(savedAddress) && !manualEntry;
  function fieldContext(address) {
    const company = companyLine("shipping", address);
    return { country: address.country, company: { shipping: company, billing: company } };
  }
  const addressContext = fieldContext(useSavedAddress && savedAddress ? savedAddress : fromAddressForm(form, "shipping"));
  const methodContext = {
    ...confirmedAddress ? fieldContext(confirmedAddress) : {},
    methods: selectedRate ? [methodKey(selectedRate)] : []
  };
  const addressFieldsMissing = subStep === "shipping-method" && confirmedAddress !== null && customFields?.isValid("shipping", fieldContext(confirmedAddress)) === false;
  useEffect(() => {
    if (addressFieldsMissing) {
      setSubStep("address");
    }
  }, [addressFieldsMissing]);
  useEffect(() => {
    if (!isBoxtalConnectSelected || !confirmedAddress || !rateId) {
      setBoxtalLabelHtml("");
      return;
    }
    let cancelled = false;
    (async () => {
      try {
        const label = await fetchBoxtalParcelPointLabel(rateId);
        if (!cancelled) {
          setBoxtalLabelHtml(label ?? "");
        }
      } catch {
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [isBoxtalConnectSelected, confirmedAddress, rateId]);
  useEffect(() => {
    if (!isLaPosteSelected || !confirmedAddress || !rateId) {
      setLaposteLabelHtml("");
      return;
    }
    let cancelled = false;
    (async () => {
      try {
        const label = await fetchLaPosteParcelPointLabel(rateId);
        if (!cancelled) {
          setLaposteLabelHtml(label ?? "");
        }
      } catch {
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [isLaPosteSelected, confirmedAddress, rateId]);
  useEffect(() => {
    if (subStep !== "shipping-method" || rates.length === 0) {
      return;
    }
    setRateId((current) => {
      if (current && rates.some((rate) => rate.rate_id === current)) {
        return current;
      }
      return rates.find((rate) => rate.selected)?.rate_id ?? rates[0].rate_id;
    });
  }, [subStep, rates]);
  useEffect(() => {
    if (!progressiveForm || !googlePlacesApiKey || useSavedAddress || !hasMarketingConsent) {
      return;
    }
    let autocomplete = null;
    let listener = null;
    let cancelled = false;
    loadGooglePlaces(googlePlacesApiKey).then(() => {
      if (cancelled || !address1InputRef.current) {
        return;
      }
      autocomplete = new google.maps.places.Autocomplete(address1InputRef.current, {
        types: ["address"]
      });
      listener = autocomplete.addListener("place_changed", () => {
        const place = autocomplete?.getPlace();
        if (!place) {
          return;
        }
        const parsed = parseAddressComponents(place);
        countBrowser("address_autocomplete_used");
        setForm((current) => ({
          ...current,
          address_1: parsed.address1 || address1InputRef.current?.value || "",
          city: parsed.city,
          postcode: parsed.postcode,
          country: parsed.country || current.country,
          state: matchState(parsed.country || current.country, parsed.stateShort, parsed.stateLong)
        }));
        setExpanded(true);
      });
    }).catch(() => {
    });
    return () => {
      cancelled = true;
      listener?.remove();
    };
  }, [progressiveForm, googlePlacesApiKey, useSavedAddress, hasMarketingConsent]);
  function handleEditSavedAddress() {
    if (!savedAddress) {
      return;
    }
    setForm(toAddressForm(savedAddress));
    setManualEntry(true);
    setExpanded(true);
  }
  function handleUseNewAddress() {
    setForm(emptyAddress(resolveDefaultCountry(cart?.shipping_address?.country, shippingCountries)));
    setManualEntry(true);
    setExpanded(!progressiveForm);
  }
  function setField(key, value) {
    setForm((current) => ({ ...current, [key]: value }));
  }
  function clearError(field) {
    setErrors((current) => current[field] ? { ...current, [field]: "" } : current);
  }
  async function handleAddressSubmit(event) {
    event.preventDefault();
    const customFieldsValid = customFields?.validate("shipping", addressContext) ?? true;
    if (!useSavedAddress && progressiveForm && !expanded) {
      const hiddenFieldErrors = missingFields("shipping", form, COLLAPSED_KEYS);
      if (Object.keys(hiddenFieldErrors).length > 0 || !customFieldsValid) {
        setExpanded(true);
        setErrors((current) => ({ ...current, ...hiddenFieldErrors }));
        focusFirstError(stepRootRef.current);
        return;
      }
    }
    if (useSavedAddress && savedAddress) {
      const missing = missingEnforcedFields("shipping", savedAddress);
      if (Object.keys(missing).length > 0) {
        handleEditSavedAddress();
        setErrors(missing);
        focusFirstError(stepRootRef.current);
        return;
      }
    }
    const formErrors = validateForm(event.currentTarget);
    setErrors(formErrors);
    if (Object.keys(formErrors).length > 0 || !customFieldsValid) {
      focusFirstError(stepRootRef.current);
      return;
    }
    setSubmitting(true);
    setServerError("");
    const address = useSavedAddress && savedAddress ? savedAddress : fromAddressForm(form, "shipping");
    try {
      if (!useSavedAddress) {
        await storeApi.updateCustomer({ shipping_address: { ...address }, billing_address: { ...address } });
      }
      await customFields?.save("shipping", addressContext);
      await onRefreshCart();
      setConfirmedAddress(address);
      setSubStep("shipping-method");
    } catch (error) {
      setServerError(error instanceof Error ? error.message : __("An error occurred, please try again."));
    } finally {
      setSubmitting(false);
    }
  }
  function handleChangeAddress() {
    setSubStep("address");
  }
  async function handleSelectRate(newRateId) {
    const previousRateId = rateId;
    setRateId(newRateId);
    setServerError("");
    setUpdatingRate(true);
    onSelectRate();
    try {
      await storeApi.selectShippingRate(cart?.shipping_rates[0]?.package_id ?? 0, newRateId);
      await onRefreshCart();
    } catch (error) {
      setRateId(previousRateId);
      setServerError(error instanceof Error ? error.message : __("An error occurred, please try again."));
    } finally {
      setUpdatingRate(false);
    }
  }
  async function handleConfirmShipping(event) {
    event.preventDefault();
    if (!confirmedAddress) {
      return;
    }
    if (customFields?.validate("shipping-method", methodContext) === false) {
      focusFirstError(stepRootRef.current);
      return;
    }
    setSubmitting(true);
    setServerError("");
    try {
      let addressForOrder = confirmedAddress;
      let pickupPoint;
      if (isBoxtalConnectSelected || isLaPosteSelected) {
        const point = parseParcelPointFromDom(isBoxtalConnectSelected ? boxtalLabelRef.current : laposteLabelRef.current);
        if (point) {
          addressForOrder = {
            first_name: confirmedAddress.first_name,
            last_name: confirmedAddress.last_name,
            company: confirmedAddress.company,
            address_1: point.address,
            address_2: point.name,
            city: point.city,
            postcode: point.postcode,
            // Non fourni par le libellé — le point relais est dans tous les cas
            // rattaché à la même zone de livraison que l'adresse du client.
            country: confirmedAddress.country,
            // Même zone que l'adresse du client : sa région reste valable (exigée par
            // WooCommerce dans certains pays).
            state: confirmedAddress.state,
            phone: confirmedAddress.phone
          };
          pickupPoint = {
            name: point.name,
            address: point.address,
            postcode: point.postcode,
            city: point.city,
            country: confirmedAddress.country
          };
          await storeApi.updateCustomer({ shipping_address: { ...addressForOrder } });
        }
      }
      if (rateId) {
        await storeApi.selectShippingRate(cart?.shipping_rates[0]?.package_id ?? 0, rateId);
      }
      await customFields?.save("shipping-method", methodContext);
      await onRefreshCart();
      onComplete({
        firstName: addressForOrder.first_name,
        lastName: addressForOrder.last_name,
        company: addressForOrder.company,
        address1: addressForOrder.address_1,
        address2: addressForOrder.address_2,
        city: addressForOrder.city,
        postcode: addressForOrder.postcode,
        country: addressForOrder.country,
        state: addressForOrder.state ?? "",
        phone: addressForOrder.phone,
        rateId,
        pickupPoint,
        customerAddress: confirmedAddress
      });
    } catch (error) {
      setServerError(error instanceof Error ? error.message : __("An error occurred, please try again."));
    } finally {
      setSubmitting(false);
    }
  }
  if (subStep === "shipping-method" && confirmedAddress) {
    return /* @__PURE__ */ jsxs("form", { ref: stepRootRef, className: "chic-step", onSubmit: handleConfirmShipping, noValidate: true, children: [
      /* @__PURE__ */ jsx("h2", { children: stepName }),
      /* @__PURE__ */ jsxs("div", { className: "chic-shipping-address-summary", children: [
        /* @__PURE__ */ jsx("h3", { children: __("Shipping address") }),
        /* @__PURE__ */ jsx("button", { type: "button", className: "chic-shipping-address-summary__change", onClick: handleChangeAddress, children: __("Change address") })
      ] }),
      /* @__PURE__ */ jsxs("div", { className: "chic-shipping-address-card", children: [
        /* @__PURE__ */ jsxs("strong", { children: [
          confirmedAddress.first_name,
          " ",
          confirmedAddress.last_name
        ] }),
        companyLine("shipping", confirmedAddress) && /* @__PURE__ */ jsx("span", { children: companyLine("shipping", confirmedAddress) }),
        /* @__PURE__ */ jsx("span", { children: [confirmedAddress.address_1, confirmedAddress.address_2].filter(Boolean).join(", ") }),
        /* @__PURE__ */ jsxs("span", { children: [
          confirmedAddress.postcode,
          ", ",
          confirmedAddress.city,
          ",",
          " ",
          [stateLabel(confirmedAddress.country, confirmedAddress.state), shippingCountries[confirmedAddress.country] ?? confirmedAddress.country].filter(Boolean).join(", ")
        ] }),
        confirmedAddress.phone && /* @__PURE__ */ jsx("span", { children: confirmedAddress.phone })
      ] }),
      /* @__PURE__ */ jsx("h3", { className: "chic-shipping-methods-title", children: __("Select a shipping method") }),
      false,
      rates.length > 0 ? /* @__PURE__ */ jsx("div", { className: "chic-shipping-rates", children: rates.map((rate) => {
        const isFree = Number(rate.price) === 0;
        const isSelected = rateId === rate.rate_id;
        const isThisRateBoxtal = boxtalEnabled && rate.method_id === BOXTAL_CONNECT_METHOD_ID;
        const isThisRateLaPoste = laposteEnabled && rate.method_id === LAPOSTE_METHOD_ID;
        return /* @__PURE__ */ jsxs("label", { className: `chic-shipping-rate ${isSelected ? "is-selected" : ""}`, children: [
          /* @__PURE__ */ jsxs("span", { className: "chic-shipping-rate__row", children: [
            /* @__PURE__ */ jsx(
              "input",
              {
                type: "radio",
                name: "shipping-rate",
                value: rate.rate_id,
                checked: isSelected,
                disabled: updatingRate,
                onChange: () => handleSelectRate(rate.rate_id)
              }
            ),
            /* @__PURE__ */ jsxs("span", { className: "chic-shipping-rate__body", children: [
              /* @__PURE__ */ jsx("strong", { children: rate.name }),
              rate.delivery_time && /* @__PURE__ */ jsxs("span", { className: "chic-shipping-rate__delivery", children: [
                __("Estimated delivery:"),
                " ",
                rate.delivery_time
              ] })
            ] }),
            /* @__PURE__ */ jsxs("span", { className: "chic-shipping-rate__price", children: [
              isFree ? freeShippingLabel : cart ? formatMoney(ratePrice(cart, rate), cart.totals) : rate.price,
              cart && /* @__PURE__ */ jsx(PriceLabel, { cart, tax: rate.taxes })
            ] }),
            rate.description && /* @__PURE__ */ jsx("span", { className: "chic-shipping-rate__info", title: rate.description, children: /* @__PURE__ */ jsx(InfoIcon, {}) })
          ] }),
          isThisRateBoxtal && isSelected && boxtalLabelHtml && // HTML fourni par le plugin Boxtal Connect lui-même (point relais le
          // plus proche + lien "Choisir un autre point relais") — son propre
          // script, déjà chargé sur la page, repère ce même balisage par ses
          // classes/attributs data- et gère l'ouverture de la carte ainsi que la
          // mise à jour de l'affichage après sélection, indépendamment de React.
          // Imbriqué dans la tile du mode de livraison (pas en dessous de la
          // liste) pour que le point relais choisi reste visuellement rattaché
          // à son mode de livraison.
          /* @__PURE__ */ jsx(
            "div",
            {
              ref: boxtalLabelRef,
              onClickCapture: onRelayLabelClick,
              className: "chic-boxtal-parcel-point",
              dangerouslySetInnerHTML: { __html: boxtalLabelHtml }
            }
          ),
          isThisRateLaPoste && isSelected && laposteLabelHtml && // Même patron que pour Boxtal Connect ci-dessus — voir le
          // commentaire de la branche Boxtal pour le détail.
          /* @__PURE__ */ jsx(
            "div",
            {
              ref: laposteLabelRef,
              onClickCapture: onRelayLabelClick,
              className: "chic-laposte-parcel-point",
              dangerouslySetInnerHTML: { __html: laposteLabelHtml }
            }
          )
        ] }, rate.rate_id);
      }) }) : /* @__PURE__ */ jsx("p", { className: "chic-shipping-rates-empty", children: __("No shipping method available for this address.") }),
      Object.values(customFieldNodes(customFields, customFields?.list("shipping-method", methodContext) ?? [])),
      serverError && /* @__PURE__ */ jsx("p", { className: "chic-field-error", children: serverError }),
      /* @__PURE__ */ jsx("button", { type: "submit", disabled: submitting || updatingRate || !rateId, children: submitting ? /* @__PURE__ */ jsx(ButtonSpinner, { label: __("Saving") }) : toSentenceCase(ctaLabels.shippingMethod) })
    ] });
  }
  const addressCustomFields = customFieldNodes(customFields, customFields?.list("shipping", addressContext) ?? []);
  return /* @__PURE__ */ jsxs("form", { ref: stepRootRef, className: "chic-step", onSubmit: handleAddressSubmit, noValidate: true, children: [
    /* @__PURE__ */ jsx("h2", { children: stepName }),
    savedAddress && /* @__PURE__ */ jsxs("div", { className: "chic-address-choice", children: [
      /* @__PURE__ */ jsxs("div", { className: `chic-address-tile ${useSavedAddress ? "is-selected" : ""}`, children: [
        /* @__PURE__ */ jsxs("button", { type: "button", className: "chic-address-tile__select", onClick: () => setManualEntry(false), children: [
          /* @__PURE__ */ jsx("span", { className: "chic-address-tile__radio", "aria-hidden": "true" }),
          /* @__PURE__ */ jsxs("span", { className: "chic-address-tile__text", children: [
            /* @__PURE__ */ jsxs("strong", { children: [
              savedAddress.first_name,
              " ",
              savedAddress.last_name
            ] }),
            /* @__PURE__ */ jsxs("span", { children: [
              [savedAddress.address_1, savedAddress.address_2].filter(Boolean).join(", "),
              ", ",
              savedAddress.postcode,
              " ",
              savedAddress.city,
              ", ",
              savedAddress.country
            ] })
          ] })
        ] }),
        /* @__PURE__ */ jsx("button", { type: "button", className: "chic-address-tile__edit", onClick: handleEditSavedAddress, children: _x("Edit", "address") })
      ] }),
      /* @__PURE__ */ jsx("button", { type: "button", className: "chic-address-choice__other", onClick: handleUseNewAddress, children: __("Use a different address") })
    ] }),
    !useSavedAddress && /* @__PURE__ */ jsx("div", { ref: addressFormRef, className: "chic-address-fields", children: /* @__PURE__ */ jsx(
      AddressFields,
      {
        scope: "shipping",
        form,
        errors,
        countries: shippingCountries,
        onChange: setField,
        clearError,
        progressive: progressiveForm,
        collapsed: progressiveForm && !expanded,
        onExpand: () => setExpanded(true),
        address1Ref: address1InputRef,
        customFields: addressCustomFields
      }
    ) }),
    useSavedAddress && Object.values(addressCustomFields),
    serverError && /* @__PURE__ */ jsx("p", { className: "chic-field-error", children: serverError }),
    /* @__PURE__ */ jsx("button", { type: "submit", disabled: submitting, children: submitting ? /* @__PURE__ */ jsx(ButtonSpinner, { label: __("Saving") }) : toSentenceCase(ctaLabels.shippingAddress) })
  ] });
}
export {
  ShippingStep
};
