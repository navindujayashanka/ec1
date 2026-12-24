// Cascading dropdown helper for Sri Lanka Province -> District -> City
(function () {
  window.initSLLocations = function (opts) {
    const data = window.SL_LOCATIONS || {};
    const provEl = document.getElementById(opts.provinceId);
    const distEl = document.getElementById(opts.districtId);
    const cityEl = document.getElementById(opts.cityId);
    if (!provEl || !distEl || !cityEl) return;

    function fillProvinces(selected) {
      provEl.innerHTML = '<option value="">Select Province</option>';
      Object.keys(data).forEach((p) => {
        const o = document.createElement('option');
        o.value = p;
        o.textContent = p + ' Province';
        if (p === selected) o.selected = true;
        provEl.appendChild(o);
      });
    }

    function fillDistricts(province, selected) {
      distEl.innerHTML = '<option value="">Select District</option>';
      const dists = data[province] || {};
      Object.keys(dists).forEach((d) => {
        const o = document.createElement('option');
        o.value = d;
        o.textContent = d;
        if (d === selected) o.selected = true;
        distEl.appendChild(o);
      });
    }

    function fillCities(province, district, selected) {
      cityEl.innerHTML = '<option value="">Select City / Town</option>';
      const cities = (data[province] && data[province][district]) || [];
      cities.forEach((c) => {
        const o = document.createElement('option');
        o.value = c;
        o.textContent = c;
        if (c === selected) o.selected = true;
        cityEl.appendChild(o);
      });
    }

    provEl.addEventListener('change', () => {
      fillDistricts(provEl.value, '');
      fillCities('', '', '');
    });

    distEl.addEventListener('change', () => {
      fillCities(provEl.value, distEl.value, '');
    });

    const p0 = opts.defaultProvince || '';
    const d0 = opts.defaultDistrict || '';
    const c0 = opts.defaultCity || '';
    fillProvinces(p0);
    if (p0) fillDistricts(p0, d0);
    if (p0 && d0) fillCities(p0, d0, c0);

    return {
      setValues(p, d, c) {
        fillProvinces(p || '');
        fillDistricts(p || '', d || '');
        fillCities(p || '', d || '', c || '');
      },
    };
  };
})();
