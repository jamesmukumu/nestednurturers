import React, { useState, useEffect, useRef } from "react";
import { usePage } from "@inertiajs/react";

import { Sidebar } from 'primereact/sidebar';
import Button from '@/Components/Button';
import './Header.css';

export function Header() {
  const { url, props: { navigationServices = [] } } = usePage();
  const hasServices = navigationServices.length > 0;
  const currentPath = url.split("?")[0];
  const [showSideMenu, setShowSideMenu] = useState(false);
  const [openDropdown, setOpenDropdown] = useState(null);
  const [isScrolled, setIsScrolled] = useState(false);
  const [headerHeight, setHeaderHeight] = useState(0);
  const headerRef = useRef(null);

  const isActive = (path) => currentPath === path;
  const linkClass = (path) =>
    `transition ${isActive(path) ? "text-pr" : "text-black hover:text-pr"}`;

  useEffect(() => {
    const handleScroll = () => {
      setIsScrolled(window.scrollY > 50);
    };
    window.addEventListener("scroll", handleScroll);
    return () => window.removeEventListener("scroll", handleScroll);
  }, []);

  useEffect(() => {
    const header = headerRef.current;
    if (!header) return;

    const resizeObserver = new ResizeObserver(() => {
      setHeaderHeight(header.offsetHeight);
    });
    resizeObserver.observe(header);
    setHeaderHeight(header.offsetHeight);

    return () => resizeObserver.disconnect();
  }, []);

  return (
    <>
    <header ref={headerRef} className="fixed top-0 left-0 z-50 w-full bg-white shadow-md">
      {/* Top Bar */}
      <div className="bg-pr text-white py-2 border-b border-pr">
        <div className="container mx-auto px-4 flex justify-between items-center text-sm">
          <div className="flex items-center space-x-6">
            <div className="flex items-center space-x-2">
              <i className="fa-solid fa-phone text-lg"></i>
              <span>+1 (925) 316-8311</span>
            </div>
            <div className="hidden md:flex items-center space-x-2">
              <i className="fa-regular fa-envelope text-lg"></i>
              <a href="mailto:info@nestednurturers.com" className="text-white">info@nestednurturers.com</a>
            </div>
          </div>

          {/* Social Icons */}
          <div className="flex items-center space-x-5 text-white">
           <a aria-label="Facebook link"  href="https://www.facebook.com/nestednurturerz?mibextid=ZbWKwL" target="_blank">
           <i className="fa-brands fa-facebook text-xl  cursor-pointer transition"></i>
           </a>
            <a aria-label="Instagram link"  href="https://www.instagram.com/nestednurturersdoulas?igsh=NTc4MTIwNjQ2YQ%3D%3D&utm_source=qr" target="_blank">
            <i className="fa-brands fa-instagram text-xl cursor-pointer transition"></i>
            </a>
          <a aria-label="Tiktok link"  href="https://www.tiktok.com/@nestednurturersdoulas?_r=1&_t=ZT-91baqNofnZ1" target="_blank">
          <i className="fa-brands fa-tiktok text-xl cursor-pointer transition"></i>
          </a>
           <a aria-label="yelp-account" href="https://www.yelp.com/biz/nested-nurturers-martinez">
           <i className="fa-brands fa-yelp text-xl cursor-pointer transition"></i>
           </a>

          </div>
        </div>
      </div>




      <div className="container mx-auto px-6 py-4 flex items-center justify-between">

        <a
        aria-label="logo"
  href="/"
  className="transition-all duration-300 ease-in-out h-[90px]"
>
  <img
    src="/images/updates-logo.jpeg"
    alt="Logo"
    className="h-full w-auto object-contain"
  />
</a>



        <nav className="hidden lg:flex items-center gap-8 text-base font-medium">
          <a href="/" aria-label="home-page" className={linkClass("/")}>
            Home
          </a>



          <div
  className="relative"
  onMouseEnter={() => hasServices && setOpenDropdown("services")}
  onFocus={() => hasServices && setOpenDropdown("services")}
  onBlur={(event) => {
    if (!event.currentTarget.contains(event.relatedTarget)) setOpenDropdown(null);
  }}
  onKeyDown={(event) => {
    if (event.key === "Escape") setOpenDropdown(null);
  }}
  onMouseLeave={() => setOpenDropdown(null)}
>
  {/* Hover wrapper (IMPORTANT) */}
  <div className="flex flex-col">
    {/* Trigger */}
    <a
      href="/services"
      aria-label="services-page"
      className={`flex items-center gap-2 ${linkClass("/services")}`}
    >
      Services
      {hasServices && (
        <i aria-hidden="true"
          className={`fa-solid fa-chevron-down text-xs transition-transform duration-200 ${openDropdown === "services" ? "rotate-180" : ""}`}
        />
      )}
    </a>

    {/* Dropdown */}
    {hasServices && openDropdown === "services" && (
      <div className="absolute left-0 top-full pt-2">
        <div className="w-56 rounded-xl bg-white shadow-xl z-50">
          <ul className="py-2 text-sm">
            {navigationServices.map((service) => (
              <li key={service.id}>
                <a href={`/services#service-${encodeURIComponent(service.slug)}`}
                  className="block px-4 py-2 transition hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-pr">
                  {service.title}
                </a>
              </li>
            ))}
          </ul>
        </div>
      </div>
    )}
  </div>
</div>




          <a href="/about" aria-label="about-page" className={linkClass("/about")}>
            About
          </a>
          <a href="/pricing" aria-label="pricing-page" className={linkClass("/pricing")}>
            Pricing
          </a>
          <a href="/faq" aria-label="faq-page" className={linkClass("/faq")}>
          FAQ
          </a>
          <a href="/blogs" aria-label="blogs-page" className={linkClass("/blogs")}>
            Blog
          </a>

          <Button href="/contact">
            Contact Us
          </Button>
        </nav>


        <Button
          variant="ghost"
          size="sm"
          iconOnly
          aria-label="Open navigation menu"
          onClick={() => setShowSideMenu(true)}
          className="lg:hidden text-black"
        >
        <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 0 24 24" width="24px" fill="currentColor"><path d="M0 0h24v24H0z" fill="none"/><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg>
        </Button>



      </div>
      <Sidebar visible={showSideMenu} onHide={()=>setShowSideMenu(false)} className="public-mobile-menu">
    <a aria-label="logo" href="/">
      <img className="w-auto h-13" src="/images/updates-logo.jpeg" alt="Logo"/>
    </a>

    <nav className="public-mobile-menu__links" aria-label="Mobile navigation">
      {[
        ['/', 'Home'], ['/services', 'Services'], ['/about', 'About'],
        ['/faq', 'FAQ'], ['/blogs', 'Blogs'], ['/pricing', 'Pricing'], ['/contact', 'Contact Us'],
      ].map(([href, label]) => (
        <React.Fragment key={href}>
        <a key={href} href={href} aria-current={isActive(href) ? 'page' : undefined}
          onClick={() => setShowSideMenu(false)}>{label}</a>
        {href === '/services' && hasServices && (
          <ul className="space-y-3 border-l border-gray-200 pl-4 text-sm">
            {navigationServices.map((service) => (
              <li key={service.id}>
                <a href={`/services#service-${encodeURIComponent(service.slug)}`}
                  onClick={() => setShowSideMenu(false)}>
                  {service.title}
                </a>
              </li>
            ))}
          </ul>
        )}
        </React.Fragment>
      ))}
    </nav>



</Sidebar>

    </header>
    <div aria-hidden="true" style={{ height: headerHeight }} />
    </>
  );
}
