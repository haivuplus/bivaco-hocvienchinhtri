(function (window) {
    const positions = [
        "top-right",
        "top-center",
        "top-left",
        "bottom-right",
        "bottom-center",
        "bottom-left",
    ];

    function getContainer(position) {
        if (!positions.includes(position)) position = "top-center";
        const id = "toastr-container-" + position;
        let container = document.getElementById(id);
        if (!container) {
            container = document.createElement("div");
            container.id = id;
            document.body.appendChild(container);
        }
        return container;
    }

    const toastr = {
        show(message, type = "info", options = {}) {
            const delay = options.time || 3000;
            const position = options.position || "top-center";

            const container = getContainer(position);

            const toast = document.createElement("div");
            toast.classList.add("toastr", type);

            // Thêm class show-top hoặc show-bottom tùy vị trí để chạy animation đúng
            if (position.startsWith("top")) {
                toast.classList.add("show-top");
            } else {
                toast.classList.add("show-bottom");
            }

            const iconMap = {
                success: `
                    <svg viewBox="0 0 24 24" class="toast-icon toast-icon--success" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" fill="currentColor" opacity="0.15"/>
                        <path d="M9.2 12.8l-2-2a1 1 0 10-1.4 1.4l2.7 2.7a1 1 0 001.4 0l6-6a1 1 0 10-1.4-1.4l-5.3 5.3z" fill="currentColor"/>
                    </svg>
                `,
                error: `
                    <svg viewBox="0 0 24 24" class="toast-icon toast-icon--error" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" fill="currentColor" opacity="0.15"/>
                        <path d="M8.5 8.5l7 7M15.5 8.5l-7 7"
                              stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                `,
                warning: `
                    <svg viewBox="0 0 24 24" class="toast-icon toast-icon--warning" aria-hidden="true">
                        <path d="M12 3L2 21h20L12 3z" fill="currentColor" opacity="0.15"/>
                        <path d="M12 9v5M12 17h.01"
                              stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                `,
                info: `
                    <svg viewBox="0 0 24 24" class="toast-icon toast-icon--info" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" fill="currentColor" opacity="0.15"/>
                        <path d="M12 10v6M12 7h.01"
                              stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                `,
            };

            // Khi render toast:
            toast.innerHTML = `
                <span class="icon">${iconMap[type]}</span>
                <span>${message}</span>
                <span class="close-btn">
                    <svg viewBox="0 0 24 24" class="toast-icon toast-icon--close" aria-hidden="true">
                        <path d="M18 6L6 18M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </span>
                <div class="progress-bar"></div>
            `;

            // Thêm animation cho progress-bar
            const progressBar = toast.querySelector(".progress-bar");
            progressBar.style.animation = `slideOut ${delay}ms linear forwards`;

            // Animation kết thúc thì xóa phần tử
            toast.addEventListener("animationend", (e) => {
                if (
                    e.animationName === "fadeUpOut" ||
                    e.animationName === "fadeDownOut"
                ) {
                    if (container.contains(toast)) container.removeChild(toast);
                }
            });

            // Nút đóng
            toast.querySelector(".close-btn").onclick = () => {
                if (position.startsWith("top")) {
                    toast.classList.remove("show-top");
                    toast.classList.add("hide-up");
                } else {
                    toast.classList.remove("show-bottom");
                    toast.classList.add("hide-down");
                }
            };

            container.appendChild(toast);

            // Tự động ẩn sau khoảng thời gian delay
            setTimeout(() => {
                if (!container.contains(toast)) return;
                if (position.startsWith("top")) {
                    toast.classList.remove("show-top");
                    toast.classList.add("hide-up");
                } else {
                    toast.classList.remove("show-bottom");
                    toast.classList.add("hide-down");
                }
            }, delay);
        },

        success(msg, opts) {
            this.show(msg, "success", opts);
        },
        error(msg, opts) {
            this.show(msg, "error", opts);
        },
        warning(msg, opts) {
            this.show(msg, "warning", opts);
        },
        info(msg, opts) {
            this.show(msg, "info", opts);
        },
    };

    window.toastr = toastr;
})(window);
