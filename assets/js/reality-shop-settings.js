function updateOption(optionName, optionValue) {
    fetch(realityShopSettings.ajax_url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=update_reality_shop_option&option_name=' + encodeURIComponent(optionName) + '&option_value=' + encodeURIComponent(optionValue)
    })
    .then(response => response.text())
    .then(data => {
        console.log('آپدیت شد:', data);
    })
    .catch(error => {
        console.error('خطا در آپدیت:', error);
    });
}
