import { updateCartCount } from "./main.js";
import { getCart, saveCart, getRemainingAllowedQty } from "./cart.js";

function getProductIdFromUrl() {
    const params = new URLSearchParams(window.location.search);
    return params.get("id");
}

function formatPrice(price) {
    return Number(price).toLocaleString("fa-IR");
}

async function fetchProduct(id) {
    try {
        const res = await fetch(`api/products-by-id.php?ids=${id}`);
        const data = await res.json();
        console.log(data);
        if (data.success && data.data.length) {
            return data.data[0];
        }
    } catch (error) {
        console.error("Error fetching product:", error);
    }
    return null;
}

let selectedSize = null;

// ====================== زوم تصویر محصول ======================
function initImageZoom() {
    const mainImageContainer = document.querySelector('.main-image');
    const mainImg = document.getElementById('productImage');

    if (!mainImageContainer || !mainImg) return;

    // زوم با حرکت موس
    mainImageContainer.addEventListener('mousemove', (e) => {
        const rect = mainImageContainer.getBoundingClientRect();
        const x = ((e.clientX - rect.left) / rect.width) * 100;
        const y = ((e.clientY - rect.top) / rect.height) * 100;

        mainImg.style.transformOrigin = `${x}% ${y}%`;
        mainImg.style.transform = 'scale(2.3)';
    });

    mainImageContainer.addEventListener('mouseleave', () => {
        mainImg.style.transform = 'scale(1)';
        mainImg.style.transformOrigin = 'center center';
    });

    // کلیک برای زوم کامل در مودال
    mainImageContainer.addEventListener('click', () => {
        showFullZoomModal(mainImg.src, mainImg.alt);
    });
}

function showFullZoomModal(src, alt) {
    let modal = document.getElementById('fullZoomModal');
    
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'fullZoomModal';
        modal.style.cssText = `
            position: fixed; inset: 0; background: rgba(0,0,0,0.97); 
            z-index: 100000; display: flex; align-items: center; 
            justify-content: center; cursor: zoom-out;
        `;
        
        modal.innerHTML = `
            <img src="${src}" alt="${alt}" style="max-width: 96%; max-height: 96vh; object-fit: contain; border-radius: 8px;">
            <button style="position: absolute; top: 25px; right: 25px; background: #fff; color: #000; border: none; width: 50px; height: 50px; border-radius: 50%; font-size: 28px; cursor: pointer; box-shadow: 0 4px 12px rgba(0,0,0,0.3);">×</button>
        `;
        
        document.body.appendChild(modal);

        modal.addEventListener('click', (e) => {
            if (e.target.tagName !== 'IMG') {
                modal.remove();
            }
        });
    } else {
        const img = modal.querySelector('img');
        if (img) {
            img.src = src;
            img.alt = alt;
        }
        modal.style.display = 'flex';
    }
}
// ============================================================

function renderProduct(product) {
    const titleEl = document.querySelector(".product-title");
    const priceEl = document.querySelector(".product-price");
    const imageEl = document.getElementById("productImage");
    const descEl = document.getElementById("productDescription");
    const sizeOptionsEl = document.getElementById("sizeOptions");

    if (titleEl) titleEl.textContent = product.name;
    if (priceEl) priceEl.textContent = formatPrice(product.price) + " تومان";
    
if (imageEl) {
        imageEl.src = product.image;
        imageEl.alt = product.name;
    }

    // رندر تصاویر ثانویه (به‌همراه عکس اصلی به‌عنوان اولین تامنیل)
    const secondaryListEl = document.getElementById("secondaryImagesList");
    if (secondaryListEl) {
        let secondaryImages = [];
        if (product.secondary_images) {
            try {
                const parsed = JSON.parse(product.secondary_images);
                if (Array.isArray(parsed)) secondaryImages = parsed;
            } catch (e) {}
        }
        const allThumbs = [product.image, ...secondaryImages];

        function renderThumbs(activeSrc) {
            secondaryListEl.innerHTML = allThumbs.map(src => `
                <img src="${src}" alt="${product.name}" class="${src === activeSrc ? 'active-thumb' : ''}">
            `).join("");
        }

        renderThumbs(product.image);

        secondaryListEl.addEventListener("click", (e) => {
            if (e.target.tagName !== "IMG") return;
            const newSrc = e.target.getAttribute("src");
            imageEl.src = newSrc;
            renderThumbs(newSrc);
        });
    }
    
    if (descEl) descEl.textContent = product.description || "توضیحات محصول";

    // رندر رنگ‌ها
    const colorMeta = {
        white: { label: "سفید", hex: "#ffffff" },
        black: { label: "مشکی", hex: "#000000" },
        sangshooy: { label: "سنگ‌شور", hex: "#8a8a8a" }
    };
    const colorOptionsEl = document.getElementById("colorOptions");
    if (colorOptionsEl) {
        const rawColors = (product.colors || "").split(',').map(c => c.trim()).filter(Boolean);
        const activeColors = rawColors.length ? rawColors : ["black"]; // پیش‌فرض مشکی برای محصولات قدیمی

        colorOptionsEl.innerHTML = activeColors.map((c, i) => {
            const meta = colorMeta[c] || { label: c, hex: "#000000" };
            return `
                <label>
                    <input type="radio" name="color" value="${c}" ${i === 0 ? "checked" : ""}>
                    <span class="color-swatch" style="background-color: ${meta.hex};" title="${meta.label}"></span>
                </label>
            `;
        }).join("");
    }

    // رندر سایزها

    // رندر سایزها
    if (sizeOptionsEl && product.sizes && product.sizes.length > 0) {
        let html = `<div class="size-groups">`;
       
        const immediate = product.sizes.filter(s => s.is_in_stock);
        if (immediate.length) {
            html += `<div class="size-group"><div class="size-group-title">تحویل فوری(1 تا 3 روز کاری):</div><div class="size-list">`;
            html += immediate.map(s => `
                <label class="size-label immediate">
                    <input type="radio" name="size" value="${s.size_name}">
                    <span class="size-box">${s.size_name}</span>
                </label>
            `).join('');
            html += `</div></div>`;
        }
        
        const orderable = product.sizes.filter(s => !s.is_in_stock);
        if (orderable.length) {
            html += `<div class="size-group"><div class="size-group-title">قابل سفارش(7 تا 10 روزکاری):</div><div class="size-list">`;
            html += orderable.map(s => `
                <label class="size-label orderable">
                    <input type="radio" name="size" value="${s.size_name}">
                    <span class="size-box">${s.size_name}</span>
                </label>
            `).join('');
            html += `</div></div>`;
        }
        html += `</div>`;
        sizeOptionsEl.innerHTML = html;

        // رویداد تغییر سایز
        sizeOptionsEl.querySelectorAll('input[name="size"]').forEach(input => {
            input.addEventListener('change', (e) => {
                selectedSize = e.target.value;
                checkProductInCart(product.id, product);
            });
        });

        const firstInput = sizeOptionsEl.querySelector('input[name="size"]');
        if (firstInput) {
            firstInput.checked = true;
            selectedSize = firstInput.value;
        }
    }

    document.title = product.name + " | توتورو شاپ";
    setupSoldOutState(product);
}

function setupSoldOutState(product) {
    const addBtn = document.getElementById("addToCartBtn");
    const qtySelector = document.querySelector(".quantity-selector");
    if (!addBtn) return;

    if (product.is_sold_out == 1) {
        if (qtySelector) qtySelector.style.display = "none";
        addBtn.textContent = "Sold Out";
        addBtn.style.backgroundColor = "#6b7280";
        addBtn.style.color = "#ffffff";
        addBtn.style.cursor = "not-allowed";
        addBtn.disabled = true;

        const newBtn = addBtn.cloneNode(true);
        addBtn.parentNode.replaceChild(newBtn, addBtn);
    } else {
        if (qtySelector) qtySelector.style.display = "flex";
        addBtn.textContent = "افزودن به سبد خرید";
        addBtn.style.backgroundColor = "";
        addBtn.style.color = "";
        addBtn.style.cursor = "pointer";
        addBtn.disabled = false;
        setupAddToCart(product.id, product);
    }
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

function addToCart(product, qty, size) {
    if (!size) {
        alert("لطفا ابتدا سایز مورد نظر خود را انتخاب کنید.");
        return;
    }
    let cart = getCart();
    const remaining = getRemainingAllowedQty(product, cart, size);
    if (remaining <= 0) {
        showToast(`امکان افزودن بیشتر از ${product.order_limit} عدد از «${product.name}» وجود ندارد.`);
        return;
    }
    const qtyToAdd = Math.min(qty, remaining);
    const existing = cart.find(item => item.id == product.id && item.size == size);
    if (existing) {
        existing.quantity += qtyToAdd;
    } else {
        cart.push({
            id: Number(product.id),
            quantity: qtyToAdd,
            size: size
        });
    }
    saveCart(cart);
    updateCartCount();
    if (qtyToAdd < qty) {
        showToast(`حداکثر ${product.order_limit} عدد از این محصول قابل سفارش است. ${qtyToAdd} عدد ${product.name} به سبد خرید اضافه شد`);
    } else {
        showToast(`${qtyToAdd} عدد ${product.name} به سبد خرید اضافه شد`);
    }
}

function updateQtyLimitState(product) {
    const qtyInput = document.getElementById("quantityInput");
    const increaseBtn = document.getElementById("increaseQty");
    if (!qtyInput || !increaseBtn) return;
    const limit = Number(product.order_limit || 0);
    if (limit <= 0) {
        increaseBtn.disabled = false;
        return;
    }
    const qty = Number(qtyInput.value);
    increaseBtn.disabled = qty >= limit;
}

function setupAddToCart(productId, product) {
    const btn = document.getElementById("addToCartBtn");
    const decreaseBtn = document.getElementById("decreaseQty");
    const increaseBtn = document.getElementById("increaseQty");
    const qtyInput = document.getElementById("quantityInput");
    if (!btn) return;

    const newBtn = btn.cloneNode(true);
    btn.parentNode.replaceChild(newBtn, btn);

    newBtn.addEventListener("click", () => {
        const qty = Number(qtyInput ? qtyInput.value : 1);
        addToCart(product, qty, selectedSize);
        checkProductInCart(productId, product);
    });

    if (decreaseBtn && increaseBtn && qtyInput) {
        decreaseBtn.addEventListener("click", () => {
            let qty = Number(qtyInput.value);
            if (qty > 1) qtyInput.value = --qty;
            updateQtyLimitState(product);
        });
        increaseBtn.addEventListener("click", () => {
            let qty = Number(qtyInput.value);
            const limit = Number(product.order_limit || 0);
            if (limit > 0 && qty + 1 > limit) {
                showToast(`حداکثر تعداد قابل سفارش برای این محصول ${limit} عدد است.`);
                return;
            }
            qtyInput.value = ++qty;
            updateQtyLimitState(product);
        });
    }
    updateQtyLimitState(product);
}

function checkProductInCart(productId, product = null) {
    const qtySelector = document.querySelector(".quantity-selector");
    const addBtn = document.getElementById("addToCartBtn");

    if (product && product.is_sold_out == 1) return;

    const cart = getCart();
    const existing = cart.find(item => item.id == productId && item.size == selectedSize);

    if (addBtn) addBtn.style.display = "block";
    if (qtySelector) qtySelector.style.display = "none";

    if (existing && qtySelector) {
        qtySelector.style.display = "flex";
        const qtyInput = document.getElementById("quantityInput");
        if (qtyInput) qtyInput.value = existing.quantity;
    }
    if (product) updateQtyLimitState(product);
}

async function initProductPage() {
    const productId = getProductIdFromUrl();
    if (!productId) return;

    const product = await fetchProduct(productId);
    if (!product) {
        document.querySelector(".product-title").textContent = "محصول یافت نشد";
        return;
    }

    renderProduct(product);
    
    // فعال‌سازی زوم بعد از رندر محصول
    setTimeout(initImageZoom, 300);
}

document.addEventListener("DOMContentLoaded", initProductPage);

// مودال راهنمای سایز
document.addEventListener("click", (e) => {
    const sizeGuideModal = document.getElementById("sizeGuideModal");
    if (!sizeGuideModal) return;

    if (e.target && e.target.id === "sizeGuideLink") {
        e.preventDefault();
        sizeGuideModal.style.display = "flex";
    }
    if (e.target === sizeGuideModal) {
        sizeGuideModal.style.display = "none";
    }
});