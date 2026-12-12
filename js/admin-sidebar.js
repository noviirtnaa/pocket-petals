
import { logout } from "./auth.js";

export function renderAdminSidebar(activePage) {
    if (!document.getElementById("adminSidebarStyle")) {
        const style = document.createElement("style");

        style.id = "adminSidebarStyle";

        style.textContent = `
            * {
                box-sizing: border-box;
            }

            .admin-layout {
                display: flex;
                min-height: 100vh;
                background: #fff8f9;
            }

            #adminSidebar {
                flex: 0 0 245px;
                width: 245px;
                min-height: 100vh;
                background: #7a1c33;
                position: relative;
                z-index: 1001;
            }

            #adminSidebar:empty::before {
                content: "Pocket Petals";
                display: block;
                padding: 30px 18px;
                color: #ffffff;
                font-family: "Playfair Display", serif;
                font-size: 24px;
                font-weight: 700;
                text-align: center;
            }

            .admin-sidebar {
                width: 245px;
                height: 100vh;
                min-height: 100vh;
                position: sticky;
                top: 0;
                background: #7a1c33;
                padding: 30px 18px;
                display: flex;
                flex-direction: column;
            }

            .sidebar-brand {
                color: #ffffff;
                font-family: "Playfair Display", serif;
                font-size: 24px;
                font-weight: 700;
                text-align: center;
                margin-bottom: 45px;
            }

            .sidebar-menu {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }

            .sidebar-menu a {
                display: flex;
                align-items: center;
                width: 100%;
                min-height: 46px;
                padding: 12px 16px;
                border-radius: 9px;
                background: transparent;
                color: #ffffff;
                text-decoration: none;
                font-family: "Poppins", sans-serif;
                font-size: 14px;
                font-weight: 500;
                transition:
                    background 0.25s ease,
                    color 0.25s ease,
                    transform 0.25s ease;
            }

            .sidebar-menu a:hover {
                background: #fde4ea;
                color: #7a1c33;
                transform: translateX(4px);
            }

            .sidebar-menu a.active {
                background: #fde4ea;
                color: #7a1c33;
            }

            .sidebar-logout {
                display: block;
                width: 100%;
                min-height: 46px;
                margin-top: auto;
                padding: 12px 16px;
                border: 1px solid #f9ccd7;
                border-radius: 9px;
                background: transparent;
                color: #ffffff;
                font-family: "Poppins", sans-serif;
                font-size: 14px;
                font-weight: 500;
                text-align: left;
                cursor: pointer;
                transition:
                    background 0.25s ease,
                    color 0.25s ease;
            }

            .sidebar-logout:hover {
                background: #fde4ea;
                color: #7a1c33;
            }

            .admin-content {
                flex: 1;
                min-width: 0;
                padding: 30px;
                animation: pageFadeIn 0.35s ease;
            }

            .sidebar-toggle {
                display: none;
                width: 44px;
                height: 44px;
                align-items: center;
                justify-content: center;
                border: 1px solid #f1d5dc;
                border-radius: 10px;
                background: #ffffff;
                color: #7a1c33;
                font-size: 24px;
                cursor: pointer;
                margin-bottom: 20px;
            }

            .sidebar-overlay {
                display: none;
            }

            @keyframes pageFadeIn {
                from {
                    opacity: 0;
                    transform: translateY(8px);
                }

                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            @media (prefers-reduced-motion: reduce) {
                .admin-content {
                    animation: none;
                }

                .sidebar-menu a,
                .sidebar-logout {
                    transition: none;
                }
            }

            @media (max-width: 700px) {
                .admin-layout {
                    display: block;
                }

                #adminSidebar {
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 260px;
                    height: 100vh;
                    min-height: 100vh;
                    transform: translateX(-100%);
                    transition: transform 0.3s ease;
                    z-index: 1002;
                }

                #adminSidebar.sidebar-open {
                    transform: translateX(0);
                }

                .admin-sidebar {
                    width: 100%;
                    height: 100%;
                    min-height: 100vh;
                    position: relative;
                    padding: 25px 18px;
                    overflow-y: auto;
                }

                .sidebar-brand {
                    margin-bottom: 35px;
                }

                .sidebar-menu {
                    gap: 8px;
                }

                .sidebar-menu a {
                    min-height: 44px;
                }

                .sidebar-logout {
                    margin-top: auto;
                }

                .admin-content {
                    width: 100%;
                    padding: 20px;
                }

                .sidebar-toggle {
                    display: flex;
                }

                .sidebar-overlay {
                    display: block;
                    position: fixed;
                    inset: 0;
                    background: rgba(35, 10, 18, 0.4);
                    opacity: 0;
                    visibility: hidden;
                    transition:
                        opacity 0.3s ease,
                        visibility 0.3s ease;
                    z-index: 1000;
                }

                .sidebar-overlay.show {
                    opacity: 1;
                    visibility: visible;
                }

                body.sidebar-locked {
                    overflow: hidden;
                }
            }

            @media (prefers-reduced-motion: reduce) {
                #adminSidebar,
                .sidebar-overlay {
                    transition: none;
                }
            }
        `;

        document.head.appendChild(style);
    }

    const sidebarContainer = document.getElementById("adminSidebar");

    if (!sidebarContainer) return;

    sidebarContainer.innerHTML = `
        <aside class="admin-sidebar">

            <div class="sidebar-brand">
                Pocket Petals
            </div>

            <nav class="sidebar-menu">

                <a href="dashboard.html"
                   class="${activePage === "dashboard" ? "active" : ""}">
                    Dashboard
                </a>

                <a href="transaksi.html"
                   class="${activePage === "transaksi" ? "active" : ""}">
                    Transaksi
                </a>

                <a href="kategori.html"
                   class="${activePage === "kategori" ? "active" : ""}">
                    Kategori
                </a>

                <a href="katalog.html"
                   class="${activePage === "katalog" ? "active" : ""}">
                    Produk
                </a>

            </nav>

            <button class="sidebar-logout" id="sidebarLogout">
                Keluar
            </button>

        </aside>
    `;

    const adminContent = document.querySelector(".admin-content");

    if (adminContent) {
        const toggleButton = document.createElement("button");

        toggleButton.className = "sidebar-toggle";
        toggleButton.type = "button";
        toggleButton.setAttribute("aria-label", "Buka menu navigasi");
        toggleButton.setAttribute("aria-expanded", "false");
        toggleButton.innerHTML = "&#9776;";

        adminContent.prepend(toggleButton);

        const overlay = document.createElement("div");

        overlay.className = "sidebar-overlay";
        overlay.setAttribute("aria-hidden", "true");

        document.body.appendChild(overlay);

        function closeSidebar() {
            sidebarContainer.classList.remove("sidebar-open");
            overlay.classList.remove("show");
            document.body.classList.remove("sidebar-locked");

            toggleButton.setAttribute("aria-expanded", "false");
            toggleButton.setAttribute("aria-label", "Buka menu navigasi");
            toggleButton.innerHTML = "&#9776;";
        }

        function openSidebar() {
            sidebarContainer.classList.add("sidebar-open");
            overlay.classList.add("show");
            document.body.classList.add("sidebar-locked");

            toggleButton.setAttribute("aria-expanded", "true");
            toggleButton.setAttribute("aria-label", "Tutup menu navigasi");
            toggleButton.innerHTML = "&times;";
        }

        toggleButton.addEventListener("click", () => {
            if (sidebarContainer.classList.contains("sidebar-open")) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });

        overlay.addEventListener("click", closeSidebar);

        document.addEventListener("keydown", (event) => {
            if (event.key === "Escape") {
                closeSidebar();
            }
        });

        sidebarContainer
            .querySelectorAll(".sidebar-menu a")
            .forEach((link) => {
                link.addEventListener("click", closeSidebar);
            });

        window.addEventListener("resize", () => {
            if (window.innerWidth > 700) {
                closeSidebar();
            }
        });
    }

    document
        .getElementById("sidebarLogout")
        .addEventListener("click", async () => {
            await logout();
        });
}
