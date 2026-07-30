// ۱. بارگذاری محصولات ویژه برای بخش بالایی (انتخاب‌های ویژه)
async function loadFeaturedProducts() {
    try {
        const res = await fetch("/api/product_featured.php");
        const data = await res.json();
        if (data.success) {
            renderFeatured(data.data);
        }
    } catch (error) {
        console.error("Error loading featured:", error);
    }
}

// ۲. بارگذاری محصولات ویترین برای بخش پایینی (تازه‌های فروشگاه)
async function loadVitrinProducts() {
    try {
        const res = await fetch("/api/product_vitrin.php");
        const data = await res.json();
        if (data.success) {
            renderVitrin(data.data);
        }
    } catch (error) {
        console.error("Error loading vitrin:", error);
    }
}

// ۳. بارگذاری محصولات کالکشن‌های محدود
async function loadCollectionProducts() {
    try {
        const res = await fetch("/api/product_collection.php");
        const data = await res.json();
        if (data.success) {
            renderCollection(data.data);
        }
    } catch (error) {
        console.error("Error loading collection:", error);
    }
}

function formatPrice(price) {
    return Number(price).toLocaleString("fa-IR");
}

// رندر بخش بالایی (استایل بزرگ ژورنالی)
function renderFeatured(products) {
    const container = document.getElementById("featured-collections");
    if (!container) return;

    if (!products || products.length === 0) {
        container.innerHTML = "<p style='text-align:center; width:100%;'>محصول ویژه‌ای جهت نمایش در این بخش انتخاب نشده است.</p>";
        return;
    }

    container.innerHTML = products.map(product => `
        <a href="product.html?id=${product.id}" class="collection-item">
            <img src="${product.image}" alt="${product.name}" class="collection-img">
            <div class="collection-overlay"></div>
            <div class="collection-content">
                <span class="collection-name">${product.name}</span>
                <span class="collection-btn">${formatPrice(product.price)} تومان</span>
            </div>
        </a>
    `).join("");
}

// رندر بخش پایینی (استایل کارت محصول) - تازه‌های فروشگاه
function renderVitrin(products) {
    console.log(products)
    const grid = document.getElementById("product-grid");
    if (!grid) return;

    if (!products || products.length === 0) {
        grid.innerHTML = "<p>محصولی در ویترین یافت نشد.</p>";
        return;
    }

    grid.innerHTML = products.map(product => `
        <a href="product.html?id=${product.id}" class="product-card" data-id="${product.id}">
<div class="product-img-box">
    <img src="${product.image}" alt="${product.name}" loading="lazy" />

    ${
        product.is_sold_out == 1
            ? `
        <div class="sold-out-overlay">
            <img src="assets/pics/sold-out.png" alt="Sold Out">
        </div>
    `
            : ""
    }
</div>
            <div class="product-info">
                <h3 class="product-name">${product.name}</h3>
                <span class="product-price">${formatPrice(product.price)} تومان</span>
                <button class="add-to-bag" type="button">مشاهده جزییات</button>
            </div>
        </a>
    `).join("");
}

// رندر بخش کالکشن‌های محدود (دقیقا مشابه ظاهر ویترین)
function renderCollection(products) {
    const grid = document.getElementById("collection-grid");
    if (!grid) return;

    if (!products || products.length === 0) {
        grid.innerHTML = "<p>محصولی در کالکشن‌های محدود یافت نشد.</p>";
        return;
    }

    grid.innerHTML = products.map(product => `
        <a href="product.html?id=${product.id}" class="product-card" data-id="${product.id}">
<div class="product-img-box">
    <img src="${product.image}" alt="${product.name}" loading="lazy" />

    ${
        product.is_sold_out == 1
            ? `
        <div class="sold-out-overlay">
            <img src="assets/pics/sold-out.png" alt="Sold Out">
        </div>
    `
            : ""
    }
</div>
            <div class="product-info">
                <h3 class="product-name">${product.name}</h3>
                <span class="product-price">${formatPrice(product.price)} تومان</span>
                <button class="add-to-bag" type="button">مشاهده جزییات</button>
            </div>
        </a>
    `).join("");
}

function initMobileDropdown() {
    const dropdown = document.querySelector(".dropdown");
    const dropdownToggle = document.querySelector(".dropdown-toggle");
    if (dropdownToggle && dropdown) {
        dropdownToggle.addEventListener("click", (e) => {
            if (window.innerWidth <= 768) {
                e.preventDefault();
                e.stopPropagation();
                dropdown.classList.toggle("open");
            }
        });
    }
}

document.addEventListener("DOMContentLoaded", () => {
    loadFeaturedProducts();    // اجرای بخش بالا
    loadVitrinProducts();      // اجرای بخش تازه‌های فروشگاه
    loadCollectionProducts();  // اجرای بخش کالکشن‌های محدود
    initMobileDropdown();
});
// خبرنامه
// خبرنامه با نوتیفیکیشن
const newsletterForm = document.getElementById('newsletterForm');
if (newsletterForm) {
    newsletterForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const phone = document.getElementById('newsletterPhone').value.trim();
        if (!phone) {
            showToast("شماره موبایل را وارد کنید", "#dc3545");
            return;
        }
        try {
            const res = await fetch('api/newsletter.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ phone })
            });
            const result = await res.json();
            if (result.success) {
                showToast("به توتورو شاپ خوش آمدید!", "#4f6145");
                newsletterForm.reset();
                if (result.isNew) {
                    sendWelcomeSms(phone);
                }
            } else {
                showToast(result.message || "خطا در ثبت", "#dc3545");
            }
        } catch (err) {
            showToast("خطا در ارتباط با سرور", "#dc3545");
        }
    });
}

// ارسال پیامک خوشامدگویی از طریق الگوی تاییدشده ملی‌پیامک (bodyId: 495065)
async function sendWelcomeSms(phone) {
    try {
        await fetch('send-sms.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                to: phone,
                bodyId: 495065,
                args: [phone]
            })
        });
    } catch (err) {
        console.error("Error sending welcome SMS:", err);
    }
}
function showToast(message, color = 'rgb(167 40 40)') {
    let toast = document.getElementById("custom-toast");
    if (!toast) {
        toast = document.createElement("div");
        toast.id = "custom-toast";
        toast.style.cssText = `
            position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%);
            background: ${color}; color: white; padding: 14px 24px; border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3); z-index: 10000; font-size: 15px;
            opacity: 0; transition: all 0.3s; font-weight: 500;
        `;
        document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.style.background = color;
    toast.style.opacity = "1";
    toast.style.bottom = "30px";

    setTimeout(() => {
        toast.style.opacity = "0";
        toast.style.bottom = "20px";
    }, 2800);
}
// مودال راهنمای سایز
function openSizeGuide() {
    document.getElementById("sizeGuideModal").style.display = "flex";
}

function closeSizeModal() {
    document.getElementById("sizeGuideModal").style.display = "none";
}

// رویداد کلیک روی لینک
document.addEventListener("click", (e) => {
    if (e.target.id === "sizeGuideLink") {
        e.preventDefault();
        openSizeGuide();
    }
});