import { Contact } from "@/comps/Contact";
import { Footer } from "@/comps/Foot";
import { Header } from "@/comps/Header";
import { Seo } from "@/comps/SEO";
import ServiceCard from "@/Components/Services/ServiceCard";
import Button from "@/Components/Button";
export default function Services({ services = [], uscities }) {
    return (
        <div>
            <Seo
                title="Postpartum & Birth Doula Services in the Bay Area"
                description="Explore birth, daytime postpartum and overnight doula support from Nested Nurturers in the San Francisco Bay Area. Book a free consultation."
                url="/services"
                schema={{
                    "@context": "https://schema.org",
                    "@graph": [
                        {
                            "@type": "WebPage",
                            "@id": "https://nestednurturers.com/services#webpage",
                            url: "https://nestednurturers.com/services",
                            name: "Nested Nurturers | Doulas Services SF Bay",
                            isPartOf: {
                                "@id": "https://nestednurturers.com/#website",
                            },
                            about: {
                                "@id": "https://nestednurturers.com/#organization",
                            },
                            primaryImageOfPage: {
                                "@id": "https://nestednurturers.com/#primaryimage",
                            },
                            image: {
                                "@id": "https://nestednurturers.com/#primaryimage",
                            },
                            thumbnailUrl: "https://nestednurturers.com/images/logo.webp",
                            description:
                                "Nested Nurturers offers compassionate, personalized doula support in the Bay Area, California. We provide prenatal, birth, and postpartum care to help families feel confident, supported, and empowered throughout their parenthood journey",
                            breadcrumb: {
                                "@id": "https://nestednurturers.com/#breadcrumb",
                            },
                            inLanguage: "en-US",
                            potentialAction: [
                                {
                                    "@type": "ReadAction",
                                    target: ["https://nestednurturers.com/"],
                                },
                            ],
                        },
                        {
                            "@type": "ImageObject",
                            inLanguage: "en-US",
                            "@id": "https://nestednurturers.com/#primaryimage",
                            url: "https://nestednurturers.com/images/logo.webp",
                            contentUrl: "https://nestednurturers.com/images/logo.webp",
                            width: 1200,
                            height: 799,
                        },
                        {
                            "@type": "BreadcrumbList",
                            "@id": "https://nestednurturers.com/#breadcrumb",
                            itemListElement: [
                                {
                                    "@type": "ListItem",
                                    position: 1,
                                    name: "Services",
                                    item: "https://nestednurturers.com/services",
                                },
                                {
                                    "@type": "ListItem",
                                    position: 2,
                                    name: "Home",
                                    item: "https://nestednurturers.com",
                                },

                            ],
                        },
                        {
                            "@type": "WebSite",
                            "@id": "https://nestednurturers.com/#website",
                            url: "https://nestednurturers.com/",
                            name: "Nested Nurturers",
                            description:
                                "Nested Nurturers|Nested Nurturers offers compassionate, personalized doula support in the Bay Area, California. We provide prenatal, birth, and postpartum care to help families feel confident, supported, and empowered throughout their parenthood journey",
                            publisher: {
                                "@id": "https://nestednurturers.com/#organization",
                            },
                            potentialAction: [
                                {
                                    "@type": "SearchAction",
                                    target: {
                                        "@type": "EntryPoint",
                                        urlTemplate:
                                            "https://nestednurturers.com/?s={search_term_string}",
                                    },
                                    "query-input": {
                                        "@type": "PropertyValueSpecification",
                                        valueRequired: true,
                                        valueName: "search_term_string",
                                    },
                                },
                            ],
                            inLanguage: "en-US",
                        },
                        {
                            "@type": "Organization",
                            "@id": "https://nestednurturers.com/#organization",
                            name: "Nested Nurturers",
                            url: "https://nestednurturers.com/",
                            logo: {
                                "@type": "ImageObject",
                                inLanguage: "en-US",
                                "@id": "https://nestednurturers.com/#/schema/logo/image/",
                                url: "https://nestednurturers.com/images/logo.webp",
                                contentUrl:
                                    "https://nestednurturers.com/images/logo.webp",
                                width: 240,
                                height: 80,
                                caption: "Nested Nurturers",
                            },
                            image: {
                                "@id": "https://nestednurturers.com/images/logo.webp",
                            },
                        },
                    ],
                }
                }
            />
            <Header />
            <section className="relative w-full py-4 h-[500px] flex items-center justify-center">
                <img
                    src="images/services/cheerful-smiling-mother-and-little-baby-kid-child.jpg"
                    alt="Birth and Postpartum Support"
                    className="absolute inset-0 w-full h-full object-cover rounded-2xl"
                />
                <div className="absolute inset-0 bg-black/40 rounded-2xl"></div>

                <div className="relative z-10 text-center px-6 max-w-2xl">
                    <h1 className="text-3xl md:text-4xl font-bold text-white mb-4">
                        Birth &amp; Postpartum Doula Services in the Bay Area
                    </h1>
                    <p className="text-lg md:text-2xl text-white mb-8 leading-relaxed">
                        Explore birth doula care, daytime postpartum support, and overnight newborn care. Tell us where you live and what kind of support would help your family.
                    </p>
                    <Button
                        href="/contact"
                        className="mb-2"
                    >
                        Book a Free Consultation
                    </Button>
                </div>
            </section>

            <section className="w-full bg-white py-16 md:py-24">
                <div className="mx-auto max-w-7xl px-6 lg:px-8">
                    <div className="mx-auto mb-12 max-w-3xl text-center md:mb-16">
                        <h2 className="text-5xl font-light text-gray-900 mb-4 tracking-wide">
                            What We Offer
                        </h2>
                        <p className="pt-5 leading-relaxed text-lg text-gray-700">
                            At Nested Nurturers, we are dedicated to providing
                            families with the essential support they need to
                            flourish during the early stages of parenthood. Our
                            services are carefully crafted to nurture both
                            parents and babies, ensuring that you feel
                            confident, empowered, and connected as you begin
                            this incredible journey
                        </p>
                        <div className="w-32 h-px bg-[#8B7355]/60 mx-auto mt-6"></div>
                    </div>

                    {services.length > 0 ? (
                        <div className="services-grid">
                            {services.map((service) => (
                                <ServiceCard key={service.id} service={service} />
                            ))}
                        </div>
                    ) : (
                        <p className="rounded-2xl border border-stone-200 px-6 py-12 text-center text-lg text-gray-600">
                            Our services will be available here soon. Please contact us to discuss support for your family.
                        </p>
                    )}
                </div>
            </section>
            <section>
                <Contact  cities={uscities ?? []}/>
            </section>
            <Footer />
        </div>
    );
}
