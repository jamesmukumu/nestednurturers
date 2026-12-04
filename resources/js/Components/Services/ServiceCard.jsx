import { Link } from "@inertiajs/react";

export default function ServiceCard({ service }) {
    return (
        <article id={`service-${service.slug}`} className="group flex h-full scroll-mt-48 flex-col overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm transition duration-300 hover:shadow-lg motion-safe:hover:-translate-y-1 motion-reduce:transition-none">
            {service.image_url && (
                <img
                    src={service.image_url}
                    alt=""
                    loading="lazy"
                    className="h-56 w-full object-cover"
                />
            )}
            <div className="flex flex-1 flex-col p-6 lg:p-8">
                <h3 className="mb-4 text-2xl font-semibold leading-snug text-gray-900">
                    {service.title}
                </h3>
                <p className="mb-6 min-h-[5.25rem] line-clamp-3 text-base leading-7 text-gray-600">
                    {service.display_overview}
                </p>
                <Link
                    href="/contact"
                    aria-label={`Book consultation for ${service.title}`}
                    className="mt-auto inline-flex items-center gap-2 self-start rounded-sm font-semibold text-[#705b40] underline-offset-4 transition-colors hover:text-gray-900 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#705b40]"
                >
                    Book consultation <span aria-hidden="true">→</span>
                </Link>
            </div>
        </article>
    );
}
