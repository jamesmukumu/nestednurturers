import { Link } from "@inertiajs/react";
import Button from "@/Components/Button";
import "./services-grid.css";

export default function ServiceCard({ service }) {
    return (
        <article
            id={`service-${service.slug}`}
            className={`service-card ${service.image_url ? "" : "service-card--without-image"}`}
        >
            {service.image_url && (
                <div className="service-card__media">
                    <Link href={`/service/${encodeURIComponent(service.slug)}`} aria-label={`Learn more about ${service.title}`}>
                        <img
                            src={service.image_url}
                            alt=""
                            loading="lazy"
                            className="service-card__image"
                        />
                    </Link>
                </div>
            )}
            <div className="service-card__body">
                <h3 className="service-card__title">
                    <Link href={`/service/${encodeURIComponent(service.slug)}`}>{service.title}</Link>
                </h3>
                <p className="service-card__preview">
                    {service.display_overview}
                </p>
                <Button href="/contact" className="service-card__book" aria-label={`Book ${service.title} now`}>Book Now</Button>
            </div>
        </article>
    );
}
