export const getLayer = (name, fallback = 0) =>
{
    const value = parseInt(getComputedStyle(document.documentElement).getPropertyValue(`--daytidy-z-${name}`), 10)

    return Number.isNaN(value) ? fallback : value
}

export const stackLayer = (base, level = 0, step = 10) => base + (level * step)
