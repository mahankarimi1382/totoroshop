import { getCart, saveCart } from "./cart.js";
import { updateCartCount } from "./main.js";

let SHIPPING_COST = 180000; // مقدار پیش‌فرض تا زمانی که از سرور خونده بشه

async function loadShippingCost() {
    try {
        const res = await fetch("api/shipping-cost.php");
        const data = await res.json();
        if (data.success) SHIPPING_COST = data.cost;
    } catch (error) {
        console.error("Error loading shipping cost:", error);
    }
}
let currentProducts = [];

function formatPrice(price) {
    return Number(price).toLocaleString("fa-IR");
}

function showToast(message) {
    let toast = document.getElementById("custom-toast");
    if (!toast) {
        toast = document.createElement("div");
        toast.id = "custom-toast";
        toast.style.cssText = `
            position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%);
            background: #111; color: white; padding: 14px 24px; border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3); z-index: 10000; font-size: 15px;
            opacity: 0; transition: all 0.3s;
        `;
        document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.style.opacity = "1";
    toast.style.bottom = "30px";
    setTimeout(() => {
        toast.style.opacity = "0";
        toast.style.bottom = "20px";
    }, 2500);
}

async function getProductsByIds(ids) {
    if (!ids.length) return [];
    const query = ids.join(",");
    try {
        const res = await fetch(`api/products-by-id.php?ids=${query}`);
        const data = await res.json();
        if (data.success) return data.data;
    } catch (error) {
        console.error("Error fetching cart products:", error);
    }
    return [];
}

function renderCartItems(products, cart) {
    const cartItemsContainer = document.getElementById("cartItemsContainer");
    const subtotalPriceEl = document.getElementById("subtotalPrice");
    const totalPriceEl = document.getElementById("totalPrice");
    const cartItemCountEl = document.getElementById("cartItemCount");
    const shippingCostEl = document.getElementById("shippingCost");

    if (!cartItemsContainer) return;

    cartItemsContainer.innerHTML = "";
    let subtotal = 0;
    let totalItems = 0;

if (cart.length === 0) {
        cartItemsContainer.innerHTML = '<p style="text-align:center; padding: 2rem;">سبد خرید شما خالی است.</p>';
        if (cartItemCountEl) cartItemCountEl.textContent = "(۰ آیتم)";
        if (subtotalPriceEl) subtotalPriceEl.textContent = "۰ تومان";
        if (totalPriceEl) totalPriceEl.textContent = "۰ تومان";
        if (shippingCostEl) shippingCostEl.textContent = `${formatPrice(SHIPPING_COST)} تومان`;
        return;
    }

    cart.forEach((itemInCart) => {
        const product = products.find((p) => Number(p.id) === Number(itemInCart.id));
        if (!product) return;

        const quantity = itemInCart.quantity;
        const itemTotal = product.price * quantity;
        subtotal += itemTotal;
        totalItems += quantity;

        const limit = Number(product.order_limit || 0);
        const isMaxReached = limit > 0 && quantity >= limit;

        cartItemsContainer.innerHTML += `
            <div class="cart-item" data-id="${product.id}" data-size="${itemInCart.size}">
                <div class="item-image"><img src="${product.image}" alt="${product.name}" /></div>
                <div class="item-details">
                    <div>
                        <div class="item-brand">A PROJECT</div>
                        <div class="item-name">${product.name}</div>
                        <div class="item-meta">سایز: ${itemInCart.size || "نامشخص"}</div>
                    </div>
                    <div class="item-controls">
                        <div class="quantity-selector">
                            <button class="minus-btn" data-id="${product.id}" data-size="${itemInCart.size}">-</button>
                            <span>${quantity}</span>
                            <button class="plus-btn" data-id="${product.id}" data-size="${itemInCart.size}" ${isMaxReached ? 'disabled title="حداکثر تعداد مجاز رسیده است"' : ''}>+</button>
                        </div>
                        <div class="item-price">${formatPrice(itemTotal)} تومان</div>
                    </div>
                </div>
                <button class="remove-btn" data-id="${product.id}" data-size="${itemInCart.size}" aria-label="حذف آیتم">
                    <svg class="trash-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 6h18" /><path d="M8 6V4h8v2" /><path d="M6 6l1 14h10l1-14" /><path d="M10 11v6" /><path d="M14 11v6" />
                    </svg>
                </button>
            </div>`;
    });

    if (cartItemCountEl) cartItemCountEl.textContent = `(${totalItems} آیتم)`;
    if (subtotalPriceEl) subtotalPriceEl.textContent = `${formatPrice(subtotal)} تومان`;

const total = subtotal + SHIPPING_COST;
    if (totalPriceEl) totalPriceEl.textContent = `${formatPrice(total)} تومان`;
    if (shippingCostEl) shippingCostEl.textContent = `${formatPrice(SHIPPING_COST)} تومان`;

    attachEventListeners();
}

function attachEventListeners() {
    document.querySelectorAll(".minus-btn").forEach((btn) => {
        btn.addEventListener("click", () => changeQuantity(btn.dataset.id, btn.dataset.size, -1));
    });
    document.querySelectorAll(".plus-btn").forEach((btn) => {
        btn.addEventListener("click", () => changeQuantity(btn.dataset.id, btn.dataset.size, 1));
    });
    document.querySelectorAll(".remove-btn").forEach((btn) => {
        btn.addEventListener("click", () => removeItem(btn.dataset.id, btn.dataset.size));
    });
}

function changeQuantity(id, size, delta) {
    let cart = getCart();
    const item = cart.find((i) => i.id == id && i.size == size);
    if (!item) return;

    if (delta > 0) {
        const product = currentProducts.find((p) => p.id == id);
        const limit = product ? Number(product.order_limit || 0) : 0;
        if (limit > 0 && item.quantity + delta > limit) {
            showToast(`حداکثر تعداد قابل سفارش برای «${product.name}» ${limit} عدد است.`);
            return;
        }
    }

    item.quantity += delta;
    if (item.quantity < 1) cart = cart.filter((i) => !(i.id == id && i.size == size));
    saveCart(cart);
    updateCartCount();
    initCartPage();
}

function removeItem(id, size) {
    let cart = getCart().filter((i) => !(i.id == id && i.size == size));
    saveCart(cart);
    updateCartCount();
    initCartPage();
}

async function initCartPage() {
    const cart = getCart();
    const ids = cart.map((c) => c.id);
    const products = await getProductsByIds(ids);
    currentProducts = products;
    renderCartItems(products, cart);
    setupCheckout(products);
}

function setupCheckout(products) {
    const modal = document.getElementById("checkoutModal");
    const checkoutBtn = document.getElementById("checkoutBtn");
    const closeBtn = document.querySelector(".close-modal");
    const checkoutForm = document.getElementById("checkoutForm");

    if (!checkoutBtn || !modal) return;

    checkoutBtn.addEventListener("click", () => {
        const cart = getCart();
        if (cart.length === 0) {
            alert("سبد خرید شما خالی است.");
            return;
        }
        modal.classList.add("active");
    });

    if (closeBtn) closeBtn.addEventListener("click", () => { modal.classList.remove("active"); });

    window.addEventListener("click", (event) => {
        if (event.target == modal) modal.classList.remove("active");
    });

    if (checkoutForm) {
        const newForm = checkoutForm.cloneNode(true);
        checkoutForm.parentNode.replaceChild(newForm, checkoutForm);
        newForm.addEventListener("submit", async (e) => {
            e.preventDefault();

            const fullName = newForm.fullName.value.trim();
            const phone = newForm.phone.value.trim();
            const province = newForm.province.value.trim();
            const city = newForm.city.value.trim();
            const addressDetail = newForm.addressDetail.value.trim();
            const postalCode = newForm.postalCode.value.trim();

            if (!fullName) return alert("لطفا نام و نام خانوادگی را وارد کنید");
            if (!phone || phone.length < 10) return alert("شماره موبایل معتبر وارد کنید");
            if (!province) return alert("استان را وارد کنید");
            if (!city) return alert("شهر را وارد کنید");
            if (!addressDetail) return alert("آدرس دقیق را وارد کنید");
            if (!postalCode || postalCode.length !== 10) return alert("کد پستی ۱۰ رقمی وارد کنید");

            const cart = getCart();
            const totalPrice = cart.reduce((total, item) => {
                const product = products.find(p => p.id == item.id);
                return total + (product ? product.price * item.quantity : 0);
            }, 0) + SHIPPING_COST;

            const orderData = {
                customer: {
                    fullName: fullName,
                    phone: phone,
                    address: `استان: ${province} - شهر: ${city} - آدرس: ${addressDetail}`,
                    postalCode: postalCode
                },
                items: cart.map(item => {
                    const product = products.find(p => p.id == item.id);
                    return {
                        id: item.id,
                        quantity: item.quantity,
                        price: product ? product.price : 0,
                        size: item.size || "نامشخص"
                    };
                }),
                totalPrice: totalPrice
            };

            try {
                const response = await fetch("api/checkout.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(orderData),
                });
                const result = await response.json();

                if (result.payment_url) {
                    window.location.href = result.payment_url;
                } else {
                    alert(result.message || "خطا در اتصال به درگاه پرداخت");
                }
            } catch (error) {
                console.error("Error submitting order:", error);
                alert("خطایی در اتصال به درگاه رخ داد. لطفا دوباره تلاش کنید.");
            }
        });
    }
}

document.addEventListener("DOMContentLoaded", async () => {
    await loadShippingCost();
    initCartPage();
});