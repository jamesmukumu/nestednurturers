import { Link } from "@inertiajs/react";
import Button from "@/Components/Button";
import ServiceCard from "@/Components/Services/ServiceCard";
import { Header } from "@/comps/Header";
import { Footer } from "@/comps/Foot";
import { Contact } from "@/comps/Contact";
import { Seo } from "@/comps/SEO";
import "./service-detail.css";

const steps = [
    ["Start with a conversation", "Tell us about your family, your questions, and the support you are looking for."],
    ["Explore your support options", "Discuss your preferences and schedule so we can help you find the right fit."],
    ["Plan your next steps", "Together, we can work through the details and help you prepare for the care ahead."],
];

const values = [
    ["pi pi-heart", "Care centered on your family", "Support that starts with your needs and preferences."],
    ["pi pi-comments", "Space for your questions", "A conversation where your concerns can be heard."],
    ["pi pi-users", "Support for the transition", "Practical guidance as your family grows and changes."],
    ["pi pi-calendar", "A thoughtful plan", "Discuss care options that fit your family's schedule."],
];

export default function ServiceShow({ service, relatedServices = [], uscities = [] }) {
    const path = `/service/${encodeURIComponent(service.slug)}`;

    return (
        <>
            <Seo title={service.title} description={service.display_overview} url={path}
                image={service.image_url || undefined}
                schema={{
                    "@context": "https://schema.org",
                    "@type": "Service",
                    name: service.title,
                    description: service.display_overview,
                    url: `https://nestednurturers.com${path}`,
                    image: service.image_url || undefined,
                    provider: { "@type": "Organization", name: "Nested Nurturers", url: "https://nestednurturers.com" },
                }} />
            <Header />
            <main className="service-detail">
                <section className={`service-detail__hero ${service.image_url ? "" : "service-detail__hero--plain"}`} aria-labelledby="service-title">
                    {service.image_url && <img className="service-detail__hero-image" src={service.image_url} alt="" fetchPriority="high" />}
                    <div className="service-detail__container service-detail__hero-inner">
                        <div className="service-detail__hero-copy">
                            <nav className="service-detail__breadcrumb" aria-label="Breadcrumb">
                                <Link href="/">Home</Link><span aria-hidden="true">/</span><Link href="/services">Services</Link>
                            </nav>
                            <p className="service-detail__eyebrow">Nested Nurturers · Bay Area &amp; Beyond</p>
                            <h1 id="service-title">{service.title}</h1>
                            {service.display_overview && <p className="service-detail__intro">{service.display_overview}</p>}
                            <Button href="/contact" size="lg">Book Now</Button>
                        </div>
                    </div>
                </section>

                <section className="service-detail__section" aria-labelledby="service-description-title">
                    <div className="service-detail__container">
                        <article className={`service-detail__story ${service.image_url ? "" : "service-detail__story--plain"}`}>
                            {service.image_url && <img className="service-detail__story-image" src={service.image_url} alt={service.title} loading="lazy" />}
                            <div className="service-detail__story-copy">
                                <p className="service-detail__eyebrow">Care, with you in mind</p>
                                <h2 id="service-description-title">{service.title}</h2>
                                <div className="service-detail__rich-text" dangerouslySetInnerHTML={{ __html: service.description }} />
                                <Button href="/contact">Book Now</Button>
                            </div>
                        </article>
                    </div>
                </section>

                <section className="service-detail__section service-detail__values" aria-labelledby="care-heading">
                    <div className="service-detail__container">
                        <div className="service-detail__heading">
                            <p className="service-detail__eyebrow">Our approach</p>
                            <h2 id="care-heading">Thoughtful support, every step of the way</h2>
                        </div>
                        <div className="service-detail__values-grid">
                            {values.map(([icon, title, text]) => (
                                <article className="service-detail__value" key={title}>
                                    <span className="service-detail__value-icon" aria-hidden="true"><i className={icon} /></span>
                                    <div><h3>{title}</h3><p>{text}</p></div>
                                </article>
                            ))}
                        </div>
                        <div className="service-detail__actions"><Button href="/about" variant="secondary">Get to know us</Button><Button href="/contact">Book Now</Button></div>
                    </div>
                </section>

                <section className="service-detail__section service-detail__support" aria-labelledby="support-heading">
                    <div className="service-detail__container service-detail__support-grid">
                        <div>
                            <img className="service-detail__support-logo" src="/images/logo.webp" alt="Nested Nurturers" loading="lazy" />
                            <h2 id="support-heading">Ready to feel supported?</h2>
                            <p className="service-detail__support-intro">Your consultation is the first step. Let's talk about your family, your goals, and how we can help.</p>
                            <ol className="service-detail__steps">
                                {steps.map(([title, text], index) => (
                                    <li key={title}><span className="service-detail__step-number" aria-hidden="true">{index + 1}</span><div><h3>{title}</h3><p>{text}</p></div></li>
                                ))}
                            </ol>
                        </div>
                        <aside className="service-detail__support-note">
                            <p className="service-detail__eyebrow">Bay Area &amp; Beyond</p>
                            <h3>Let's find the support that fits.</h3>
                            <p>Have questions about availability or where we serve? Reach out and tell us what you need.</p>
                            <a href="mailto:info@nestednurturers.com">info@nestednurturers.com</a>
                            <Button href="/contact">Book Now</Button>
                        </aside>
                    </div>
                </section>

                {relatedServices.length > 0 && (
                    <section className="service-detail__section" aria-labelledby="related-heading">
                        <div className="service-detail__container">
                            <div className="service-detail__heading"><p className="service-detail__eyebrow">Support for your family</p><h2 id="related-heading">Explore our other services</h2></div>
                            <div className="services-grid">{relatedServices.map((related) => <ServiceCard key={related.id} service={related} />)}</div>
                            <div className="service-detail__actions"><Button href="/services" variant="secondary">View all services</Button></div>
                        </div>
                    </section>
                )}
                <section className="service-detail__contact" aria-label="Book a consultation"><Contact cities={uscities} /></section>
            </main>
            <Footer />
        </>
    );
}
