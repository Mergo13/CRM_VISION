document.addEventListener('DOMContentLoaded', () => {
    updateCartCount();
});

function updateCartCount() {
    fetch('ajax-cart.php?action=count')
        .then(res => res.json())
        .then(data => {
            const badge = document.getElementById('cart-count');
            if (data.count > 0) {
                badge.innerText = data.count;
                badge.style.display = 'inline-block';
            } else {
                badge.style.display = 'none';
            }
        });
}

function addToCartAJAX(data) {
    const formData = new FormData();
    for (const key in data) {
        formData.append(key, data[key]);
    }

    return fetch('ajax-cart.php?action=add', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            updateCartCount();
            return true;
        }
        return false;
    });
}

function removeFromCart(id) {
    return fetch(`ajax-cart.php?action=remove&id=${id}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                updateCartCount();
                location.reload();
            }
        });
}

function updateQuantity(id, qty) {
    const formData = new FormData();
    formData.append('id', id);
    formData.append('quantity', qty);

    return fetch('ajax-cart.php?action=update', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    });
}
