document.addEventListener("DOMContentLoaded", function () {
    let surveyContainer = document.createElement("div");
    surveyContainer.id = "reality-shop-feedback";
    surveyContainer.style = "position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: flex; justify-content: center; align-items: center; z-index: 9999; display: none;";
    
    surveyContainer.innerHTML = `
        <div style="background: white; padding: 20px; border-radius: 10px; width: 400px; text-align: center;">
            <h2>چرا افزونه را غیرفعال می‌کنید؟</h2>
            <form id="reality-shop-feedback-form">
                <select id="reality-shop-reason" style="width: 100%; padding: 10px; margin: 10px 0;">
                    <option value="مشکل در عملکرد">مشکل در عملکرد</option>
                    <option value="نیاز به قابلیت‌های بیشتر">نیاز به قابلیت‌های بیشتر</option>
                    <option value="مشکل در سازگاری">مشکل در سازگاری</option>
                    <option value="دیگر نیازی ندارم">دیگر نیازی ندارم</option>
                </select>
                <button type="submit" style="background: #ff5252; color: white; padding: 10px 20px; border: none; border-radius: 5px;">ارسال بازخورد</button>
                <button type="button" id="reality-shop-cancel" style="background: #ccc; color: black; padding: 10px 20px; border: none; border-radius: 5px; margin-left: 10px;">لغو</button>
            </form>
        </div>
    `;

    document.body.appendChild(surveyContainer);

    let deactivateLinks = document.querySelectorAll(".deactivate a");
    deactivateLinks.forEach(link => {
        link.addEventListener("click", function (event) {
            if (link.href.includes("action=deactivate") && link.href.includes("reality-shop-3d")) {
                event.preventDefault();
                surveyContainer.style.display = "flex";
                
                document.getElementById("reality-shop-feedback-form").addEventListener("submit", function (e) {
                    e.preventDefault();
                    let reason = document.getElementById("reality-shop-reason").value;

                    let xhr = new XMLHttpRequest();
                    xhr.open("POST", ajaxurl, true);
                    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
                    xhr.send("action=reality_shop_save_feedback&reason=" + encodeURIComponent(reason));

                    alert("ممنون از بازخورد شما! 🙏");
                    surveyContainer.style.display = "none";
                    window.location.href = link.href;
                });

                document.getElementById("reality-shop-cancel").addEventListener("click", function () {
                    surveyContainer.style.display = "none";
                });
            }
        });
    });
});
