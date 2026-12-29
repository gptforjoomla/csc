const link = document.querySelector('[data-csc-map-url]');
const form = link?.closest('form');
const latitude = form?.elements.namedItem('jform[latitude]');
const longitude = form?.elements.namedItem('jform[longitude]');

if (latitude && longitude) {
  const updateLink = () => {
    const lat = latitude.valueAsNumber;
    const lon = longitude.valueAsNumber;
    const valid = Number.isFinite(lat) && Math.abs(lat) <= 90
      && Number.isFinite(lon) && Math.abs(lon) <= 180;

    link.hidden = !valid;
    if (valid) {
      link.href = link.dataset.cscMapUrl
        .replaceAll('{lat}', lat.toFixed(8))
        .replaceAll('{lon}', lon.toFixed(8));
    } else {
      link.removeAttribute('href');
    }
  };

  latitude.addEventListener('input', updateLink);
  longitude.addEventListener('input', updateLink);
  updateLink();
}
