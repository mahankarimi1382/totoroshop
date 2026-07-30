export function getCart() {
    const cart = localStorage.getItem("cart");
    return cart ? JSON.parse(cart) : [];
}

export function saveCart(cart) {
    localStorage.setItem("cart", JSON.stringify(cart));
}

// تعداد فعلی یک محصول (با سایز مشخص) که از قبل در سبد خرید وجود دارد
export function getCartItemQuantity(cart, productId, size) {
    const item = cart.find((i) => i.id == productId && i.size == size);
    return item ? item.quantity : 0;
}

// چند عدد دیگر از این محصول (با این سایز) مجاز به افزودن هستیم.
// اگر order_limit صفر یا نامشخص باشد یعنی محدودیتی وجود ندارد (Infinity)
export function getRemainingAllowedQty(product, cart, size) {
    const limit = Number(product.order_limit || 0);
    if (limit <= 0) return Infinity;
    const currentQty = getCartItemQuantity(cart, product.id, size);
    return Math.max(0, limit - currentQty);
}