import "./bootstrap";

import { createInertiaApp } from "@inertiajs/react";
import createServer from "@inertiajs/react/server";
import { createServer as createHttpServer } from "node:http";
import { timingSafeEqual } from "node:crypto";
import { resolvePageComponent } from "laravel-vite-plugin/inertia-helpers";
import { renderToString } from "react-dom/server";
import { PrimeReactProvider } from "primereact/api";
import { Provider } from "react-redux";
import { store } from "./store";
import ThemeManager from "./Components/ThemeManager";
import lightThemeUrl from "primereact/resources/themes/lara-light-indigo/theme.css?url";
import darkThemeUrl from "primereact/resources/themes/lara-dark-indigo/theme.css?url";

const themeUrls = { light: lightThemeUrl, dark: darkThemeUrl };
const publicPages = import.meta.glob([
    "./Pages/About.jsx",
    "./Pages/Blog/Show.jsx",
    "./Pages/Blogs/Index.jsx",
    "./Pages/Contacts.jsx",
    "./Pages/Faq.jsx",
    "./Pages/Home.jsx",
    "./Pages/Pricing.jsx",
    "./Pages/Services.jsx",
    "./Pages/Service/Show.jsx",
    "./Pages/Errors/NotFound.jsx",
]);

const renderPage = (page) =>
    createInertiaApp({
        page,
        render: renderToString,
        title: (title) => title.includes("Nested Nurturers") ? title : `${title} | Nested Nurturers`,
        resolve: (name) => resolvePageComponent(`./Pages/${name}.jsx`, publicPages),
        setup({ App, props }) {
            return (
                <Provider store={store}>
                    <PrimeReactProvider>
                        <ThemeManager themeUrls={themeUrls} />
                        <App {...props} />
                    </PrimeReactProvider>
                </Provider>
            );
        },
    });

// Managed Node hosts route HTTPS requests to their assigned PORT.
// The default local Compose service remains unchanged.
if (process.env.SSR_MANAGED === "true") {
    const token = process.env.SSR_AUTH_TOKEN;
    const port = Number(process.env.PORT || 3000);
    if (!token || token.length < 32 || !Number.isInteger(port) || port < 1 || port > 65535) {
        throw new Error("Managed SSR requires a valid port and a strong token");
    }
    const expected = Buffer.from(`Bearer ${token}`);
    const allowed = new Set(Object.keys(publicPages).map(path => path.slice(8, -4)));
    const maxBytes = 2 * 1024 * 1024;
    const server = createHttpServer(async (request, response) => {
        const reply = (status, value) => {
            response.writeHead(status, { "Content-Type": "application/json", "Cache-Control": "no-store" });
            response.end(JSON.stringify(value));
        };
        if (request.method === "GET" && request.url === "/health") return reply(200, { status: "OK" });
        if (request.method !== "POST" || request.url !== "/render") return reply(404, { status: "NOT_FOUND" });
        const actual = Buffer.from(request.headers.authorization || "");
        if (actual.length !== expected.length || !timingSafeEqual(actual, expected)) return reply(401, { status: "UNAUTHORIZED" });
        try {
            let size = 0;
            const chunks = [];
            for await (const chunk of request) {
                size += chunk.length;
                if (size > maxBytes) { reply(413, { status: "TOO_LARGE" }); return; }
                chunks.push(chunk);
            }
            const page = JSON.parse(Buffer.concat(chunks).toString("utf8"));
            if (!allowed.has(page?.component) || page?.props?.auth?.user) return reply(422, { status: "INVALID_PAGE" });
            const result = await renderPage(page);
            return reply(200, result);
        } catch {
            return reply(500, { status: "RENDER_FAILED" });
        }
    });
    server.requestTimeout = 10000;
    server.headersTimeout = 5000;
    server.listen(port, "0.0.0.0");
} else {
    createServer(renderPage);
}
