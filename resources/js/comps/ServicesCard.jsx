import { usePage } from "@inertiajs/react";
import ServiceItem from "@/Components/Services/ServiceCard";

export function ServiceCard() {
    const { navigationServices = [] } = usePage().props;

    return (
        <div className="w-full">
            {navigationServices.length > 0 ? (
                <div className="grid grid-cols-1 gap-8 md:grid-cols-2 lg:grid-cols-3">
                    {navigationServices.map((service) => (
                        <ServiceItem key={service.id} service={service} />
                    ))}
                </div>
            ) : (
                <p className="py-8 text-center text-gray-600">
                    Our services will be available here soon. Please contact us to discuss support for your family.
                </p>
            )}
        </div>
    );
}
