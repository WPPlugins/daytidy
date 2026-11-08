// Keeps sticky dashboard controls below any sticky site header or admin bar.
let initialized = false;

export const initDashboardNav = () =>
{
    if (!document.querySelector('.daytidy-fe-dashboard-nav')) return;

    const update = () =>
    {
        const headers = document.querySelectorAll('#wpadminbar, #masthead, .site-header, header[role="banner"]');
        let offset = 0;

        headers.forEach((header) =>
        {
            if (!['fixed', 'sticky'].includes(window.getComputedStyle(header).position)) return;
            offset = Math.max(offset, header.getBoundingClientRect().bottom);
        });

        document.querySelectorAll('.daytidy-fe-dashboard-nav, .daytidy-fe-dashboard-section-submit').forEach((element) =>
        {
            element.style.setProperty('--daytidy-fe-dashboard-sticky-offset', `${Math.max(0, Math.ceil(offset))}px`);
        });
    };

    update();
    if (initialized) return;
    initialized = true;
    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
};
