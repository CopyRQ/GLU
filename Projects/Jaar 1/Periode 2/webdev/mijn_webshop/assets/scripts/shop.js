// basisadres voor de api
const apiBaseUrl = (window.SHOP_API_BASE_URL || "").trim().replace(/\/+$/, "");

// basisadres voor alle productafbeeldingen
const productImagesUrl = new URL(
  "assets/images/deltarune/products/",
  document.baseURI,
);
const content = document.querySelector("#content");
const dialogue = document.querySelector(".dialogue");
let products = [];

// maak een eenvoudig html-element
function element(name, text, className) {
  const node = document.createElement(name);
  if (text !== undefined) {
    node.textContent = text;
  }
  if (className) {
    node.className = className;
  }
  return node;
}

function setDialogue(lines, previewProduct) {
  // maak het dialoogveld leeg
  dialogue.replaceChildren();
  for (const line of lines) {
    dialogue.append(element("p", `* ${line}`));
  }

  if (previewProduct) {
    const preview = element(
      "div",
      undefined,
      "shop-preview product-menu-preview",
    );
    const image = element("img");
    image.src = getProductImageUrl(previewProduct);
    image.alt = previewProduct.naam;
    preview.append(image, element("p", previewProduct.naam));
    dialogue.append(preview);
  }
}

function setContent(title, node) {
  // vervang de hoofdinhoud
  content.replaceChildren(element("h2", title));
  if (node) {
    content.append(node);
  }
}

function makeLink(label, action, selected, isBack) {
  const link = element("a", label);
  link.href = `#${action}`;
  link.dataset.action = action;
  if (selected) {
    link.classList.add("selected");
  }
  if (isBack) {
    link.dataset.gameBack = "";
  }
  return link;
}

function makeMenu(items) {
  // maak een menu uit een lijst acties
  const menu = element("ul", undefined, "game-menu");
  menu.dataset.gameMenu = "";
  for (const item of items) {
    const listItem = element("li");
    listItem.append(
      makeLink(item.label, item.action, item.selected, item.back),
    );
    menu.append(listItem);
  }
  return menu;
}

function selectMenuLink(link) {
  const menu = link.closest("[data-game-menu]");
  if (!menu) {
    return;
  }
  menu.querySelectorAll("a.selected").forEach((selectedLink) => {
    selectedLink.classList.remove("selected");
  });
  link.classList.add("selected");
}

function makeError(message, retryAction) {
  const box = element("section", undefined, "game-message");
  box.setAttribute("role", "alert");
  box.append(element("p", message));
  if (retryAction) {
    const retry = element("a", "try again");
    retry.href = `#${retryAction}`;
    retry.dataset.action = retryAction;
    retry.className = "pixel-link";
    box.append(retry);
  }
  const back = element("a", "back");
  back.href = "#menu";
  back.dataset.action = "menu";
  back.dataset.gameBack = "";
  back.className = "pixel-link";
  box.append(back);
  content.append(box);
}

function getProductImageUrl(product) {
  if (!/^[a-zA-Z0-9_-]+\.png$/.test(product.afbeelding)) {
    throw new Error("A product has an invalid image filename.");
  }
  const imageUrl = new URL(
    encodeURIComponent(product.afbeelding),
    productImagesUrl,
  );
  imageUrl.searchParams.set("v", "2");
  return imageUrl.href;
}

async function apiRequest(path, options) {
  // stop als de api niet is ingesteld
  if (!apiBaseUrl) {
    throw new Error("The PHP API URL has not been configured yet.");
  }

  let response;
  try {
    response = await fetch(`${apiBaseUrl}/${path}`, options);
  } catch (error) {
    throw new Error(
      "Could not reach the PHP API. Check its URL and CORS settings.",
    );
  }

  let result;
  try {
    result = await response.json();
  } catch (error) {
    throw new Error("The PHP API returned an invalid response.");
  }

  if (!response.ok) {
    const message =
      result && typeof result.error === "string"
        ? result.error
        : `The PHP API returned HTTP ${response.status}.`;
    throw new Error(message);
  }
  return result.data;
}

async function loadProducts() {
  // haal producten op en sla ze op
  const data = await apiRequest("products.php");
  if (!Array.isArray(data)) {
    throw new Error("The PHP API returned an invalid product list.");
  }
  products = data;
  return products;
}

function renderMenu() {
  // toon het hoofdmenu
  setDialogue([
    "Well now, a visitor.",
    "Browse if you like. Nothing here is in a hurry.",
  ]);
  setContent(
    "What would you like to do?",
    makeMenu([
      { label: "buy", action: "buy", selected: true },
      { label: "talk", action: "talk-menu" },
      { label: "exit", action: "exit" },
    ]),
  );
  const exitLink = content.querySelector('[data-action="exit"]');
  exitLink.removeAttribute("data-action");
  exitLink.setAttribute("data-game-exit", "");
  exitLink.href = "https://copyrq.github.io/GLU/";
}

async function renderBuy() {
  // toon de winkel en laad de producten
  setDialogue([
    "A collection of old finds, gathered over the years.",
    "See if anything catches your eye.",
  ]);
  setContent("Buy");
  const loading = element("p", "Loading the shelf...");
  loading.setAttribute("role", "status");
  content.append(loading);

  const items = await loadProducts();
  if (items.length === 0) {
    setContent("Buy", element("p", "There is nothing on the shelf right now."));
    return;
  }

  const menu = element("ul", undefined, "game-menu product-menu");
  menu.dataset.gameMenu = "";
  for (const [index, product] of items.entries()) {
    const link = makeLink(product.naam, `product-${product.id}`, index === 0);
    link.dataset.productId = product.id;
    link.classList.add("product-option");
    const listItem = element("li");
    listItem.append(link);
    menu.append(listItem);
  }
  const backItem = element("li");
  backItem.append(makeLink("back", "menu", false, true));
  menu.append(backItem);
  setContent("Buy", menu);
  setDialogue(
    [
      "A collection of old finds, gathered over the years.",
      "See if anything catches your eye.",
    ],
    items[0],
  );
}

function renderTalkMenu() {
  // toon de praat-opties
  setDialogue(["What would you like to talk about?"]);
  setContent(
    "Talk",
    makeMenu([
      { label: "the shop", action: "talk-shop", selected: true },
      { label: "the plushies", action: "talk-wares" },
      { label: "the shopkeeper", action: "talk-keeper" },
      { label: "back", action: "menu", back: true },
    ]),
  );
}

function renderTalk(topic) {
  // teksten voor de gekozen praat-optie
  const topics = {
    shop: "This was once part of the old Card Kingdom. A strange Knight upset its balance, and the Spade King took control.",
    wares:
      "These keepsakes have drifted in from all over the kingdom. Some may still prove useful.",
    keeper:
      "I used to serve as the court magician. Jevil was the jester, and my old companion in games.",
  };
  setDialogue([topics[topic]]);
  setContent(
    "Talk",
    makeMenu([
      { label: "the shop", action: "talk-shop", selected: topic === "shop" },
      {
        label: "the plushies",
        action: "talk-wares",
        selected: topic === "wares",
      },
      {
        label: "the shopkeeper",
        action: "talk-keeper",
        selected: topic === "keeper",
      },
      { label: "back", action: "talk-menu", back: true },
    ]),
  );
}

function getProduct(id) {
  return products.find((product) => Number(product.id) === Number(id));
}

function showProductPreview(link) {
  const previewSource = link.dataset.preview;
  if (previewSource) {
    const image = document.querySelector("#shop-preview-image");
    const name = document.querySelector("#shop-preview-name");
    if (image) {
      image.src = previewSource;
      image.alt = link.dataset.previewName || "";
    }
    if (name) {
      name.textContent = link.dataset.previewName || "";
    }
    if (image) {
      const preview = image.closest(".shop-preview");
      if (preview) {
        preview.hidden = false;
      }
    }
    return;
  }

  const product = getProduct(link.dataset.productId);
  if (product) {
    setDialogue(
      [
        "A collection of old finds, gathered over the years.",
        "See if anything catches your eye.",
      ],
      product,
    );
  }
}

function clearProductPreview() {
  const preview = document.querySelector(".shop-preview");
  if (!preview) {
    return;
  }
  preview.hidden = true;
  const image = preview.querySelector("img");
  if (image) {
    image.removeAttribute("src");
    image.alt = "";
  }
  const name = preview.querySelector("#shop-preview-name");
  if (name) {
    name.textContent = "";
  }
}

function renderProduct(product) {
  // toon productdetails
  setDialogue(
    ["A curious little find.", "Have a closer look before you decide."],
    product,
  );
  const details = element("section", undefined, "detail-product");
  details.append(
    element("h3", `${product.naam} plush`),
    element("p", formatPrice(product.prijs), "prijs"),
    element("p", product.omschrijving || ""),
  );
  const actions = makeMenu([
    { label: "buy", action: `order-${product.id}`, selected: true },
    { label: "back to the shelf", action: "buy", back: true },
  ]);
  details.append(actions);
  setContent("Product", details);
}

function renderOrder(product) {
  // toon het bestelformulier
  setDialogue(
    ["Caught your eye, has it?", "Fill out the form when you are ready."],
    product,
  );
  const form = element("form", undefined, "formulier");
  form.dataset.orderForm = "";
  form.append(hiddenInput("product_id", product.id));
  form.append(
    makeField("voornaam", "First name", "text"),
    makeField("achternaam", "Last name", "text"),
    makeField("email", "Email address", "email"),
    makeField("aantal", "Quantity", "number", { min: "1", value: "1" }),
  );
  const submit = element("input");
  submit.type = "submit";
  submit.value = "Place order";
  submit.className = "knop";
  form.append(submit);
  setContent(
    "Place your order",
    element(
      "p",
      `${product.naam} — ${formatPrice(product.prijs)}`,
      "order-product",
    ),
  );
  content.append(form);
  const back = element("a", "back");
  back.href = `#product-${product.id}`;
  back.dataset.action = `product-${product.id}`;
  back.dataset.gameBack = "";
  back.className = "pixel-link order-back";
  content.append(back);
}

function formatPrice(price) {
  return new Intl.NumberFormat("nl-NL", {
    style: "currency",
    currency: "EUR",
  }).format(Number(price));
}

function hiddenInput(name, value) {
  const input = element("input");
  input.type = "hidden";
  input.name = name;
  input.value = value;
  return input;
}

function makeField(name, labelText, type, attributes) {
  const wrapper = element("div", undefined, "veld");
  const label = element("label", labelText);
  label.htmlFor = name;
  const input = element("input");
  input.id = name;
  input.name = name;
  input.type = type;
  input.required = true;
  if (attributes) {
    for (const [key, value] of Object.entries(attributes)) {
      input[key] = value;
    }
  }
  wrapper.append(label, input);
  return wrapper;
}

async function submitOrder(form) {
  // verstuur het formulier naar de api
  const submit = form.querySelector('[type="submit"]');
  submit.disabled = true;
  const fields = Object.fromEntries(new FormData(form).entries());
  fields.product_id = Number(fields.product_id);
  fields.aantal = Number(fields.aantal);
  try {
    const result = await apiRequest("orders.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(fields),
    });
    const confirmation = element("section", undefined, "game-message");
    confirmation.append(
      element("h2", "Order received"),
      element(
        "p",
        `Your order number is ${result.order_id}. No payment has been taken.`,
      ),
    );
    const back = element("a", "back to the shop");
    back.href = "#menu";
    back.dataset.action = "menu";
    back.dataset.gameBack = "";
    back.className = "pixel-link";
    confirmation.append(back);
    setDialogue(["Your order has been recorded."]);
    content.replaceChildren(confirmation);
  } catch (error) {
    submit.disabled = false;
    const message = element("p", error.message);
    message.setAttribute("role", "alert");
    form.insertBefore(message, submit);
  }
}

content.addEventListener("click", async (event) => {
  // verwerk menu- en productknoppen
  const galleryThumb = event.target.closest("[data-gallery-thumb]");
  if (galleryThumb) {
    const mainImage = document.querySelector("#gallery-main-image");
    if (mainImage) {
      mainImage.src = galleryThumb.querySelector("img").src;
      mainImage.alt = galleryThumb.dataset.imageAlt;
      content.querySelectorAll("[data-gallery-thumb]").forEach((thumb) => {
        thumb.setAttribute("aria-pressed", String(thumb === galleryThumb));
      });
    }
    return;
  }

  const link = event.target.closest("a[data-action]");
  if (!link) {
    return;
  }
  event.preventDefault();
  selectMenuLink(link);
  const action = link.dataset.action;

  try {
    if (action === "menu") {
      renderMenu();
    } else if (action === "buy") {
      await renderBuy();
    } else if (action === "talk-menu") {
      renderTalkMenu();
    } else if (action.startsWith("talk-")) {
      renderTalk(action.slice("talk-".length));
    } else if (action.startsWith("product-")) {
      const product = getProduct(action.slice("product-".length));
      if (!product) {
        throw new Error("That product is no longer available.");
      }
      renderProduct(product);
    } else if (action.startsWith("order-")) {
      const product = getProduct(action.slice("order-".length));
      if (!product) {
        throw new Error("That product is no longer available.");
      }
      renderOrder(product);
    }
  } catch (error) {
    setContent("Something went wrong");
    makeError(error.message, action === "buy" ? "buy" : null);
  }
});

content.addEventListener("submit", async (event) => {
  // verwerk het bestelformulier
  if (event.target.matches("[data-order-form]")) {
    event.preventDefault();
    await submitOrder(event.target);
  }
});

content.addEventListener("pointerover", (event) => {
  // highlight het item onder de muis
  const menuLink = event.target.closest("[data-game-menu] a");
  if (menuLink) {
    selectMenuLink(menuLink);
    if (
      menuLink.hasAttribute("data-game-back") &&
      menuLink.closest(".product-menu")
    ) {
      clearProductPreview();
    }
  }

  const link = event.target.closest(".product-option");
  if (link) {
    showProductPreview(link);
  }
});

content.addEventListener("focusin", (event) => {
  // highlight het item met toetsenbordfocus
  const menuLink = event.target.closest("[data-game-menu] a");
  if (menuLink) {
    selectMenuLink(menuLink);
    if (
      menuLink.hasAttribute("data-game-back") &&
      menuLink.closest(".product-menu")
    ) {
      clearProductPreview();
    }
  }

  const link = event.target.closest(".product-option");
  if (link) {
    showProductPreview(link);
  }
});

document.addEventListener("keydown", (event) => {
  // ondersteun escape en pijltjestoetsen
  if (event.key === "Escape") {
    const back = content.querySelector("[data-game-back]");
    if (back) {
      event.preventDefault();
      back.click();
    }
    return;
  }
  if (event.key !== "ArrowUp" && event.key !== "ArrowDown") {
    return;
  }
  if (event.target.matches("input, select, textarea, button")) {
    return;
  }
  const links = [
    ...content.querySelectorAll("[data-game-menu] a[data-action]"),
  ];
  if (links.length === 0) {
    return;
  }
  event.preventDefault();
  const currentIndex = links.indexOf(document.activeElement);
  const direction = event.key === "ArrowDown" ? 1 : -1;
  const nextIndex = (currentIndex + direction + links.length) % links.length;
  links[nextIndex].focus();
});

document.addEventListener("click", (event) => {
  // ga terug bij de exit-knop
  const exit = event.target.closest("[data-game-exit]");
  if (exit && window.history.length > 1) {
    event.preventDefault();
    window.history.back();
  }
});
