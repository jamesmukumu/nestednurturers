import { Link } from "@inertiajs/react";
import "./services-grid.css";

export default function ServiceCard({ service }) {
    return (
        <article id={`service-${service.slug}`} className={`service-card ${service.image_url ? "" : "service-card--without-image"} scroll-mt-48 overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm transition duration-300 hover:shadow-lg motion-safe:hover:-translate-y-1 motion-reduce:transition-none`}>
            {service.image_url && (
                <img
                    src={service.image_url}
                    alt=""
                    loading="lazy"
                    className="h-56 w-full object-cover"
                />
            )}
            <div className="service-card__body">
                <h3 className="service-card__title text-2xl font-semibold leading-snug text-gray-900">
                    {service.title}
                </h3>
                <p className="service-card__preview text-base text-gray-600">
                    {service.display_overview}
                </p>
                <Link
                    href="/contact"
                    aria-label={`Book consultation for ${service.title}`}
                    className="service-card__link rounded-sm font-semibold text-[#705b40] underline-offset-4 transition-colors hover:text-gray-900 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#705b40]"
                >
                    Book consultation <span aria-hidden="true">→</span>
                </Link>
            </div>
        </article>
    );
}
