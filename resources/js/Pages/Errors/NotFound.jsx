import { Head } from "@inertiajs/react";
import Button from "@/Components/Button";
import { Header } from "@/comps/Header";
import { Footer } from "@/comps/Foot";

export default function NotFound() {
    return (
        <>
            <Head title="Page not found"><meta name="robots" content="noindex, nofollow" /></Head>
            <Header />
            <main className="mx-auto max-w-3xl px-6 py-24 text-center">
                <p className="mb-4 text-lg text-gray-600">404 — Page not found</p>
                <h1 className="mb-6 text-4xl text-gray-900">Let's help you find your way.</h1>
                <p className="mb-8 text-gray-600">This page is unavailable. Explore our current services or get in touch with our team.</p>
                <Button href="/services">Explore services</Button>
            </main>
            <Footer />
        </>
    );
}
