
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
                    flex-direction: column;
                }

                #adminSidebar {
                    width: 100%;
                    min-height: auto;
                    flex: none;
                }

                .admin-sidebar {
                    width: 100%;
                    height: auto;
                    min-height: auto;
                    position: static;
                    padding: 20px;
                }

                .sidebar-brand {
                    margin-bottom: 20px;
                }

                .sidebar-menu {
                    gap: 8px;
                }

                .sidebar-menu a {
                    min-height: 42px;
                }

                .sidebar-logout {
                    margin-top: 18px;
                }

                .admin-content {
                    padding: 20px;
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

    document
        .getElementById("sidebarLogout")
        .addEventListener("click", async () => {
            await logout();
        });
}
