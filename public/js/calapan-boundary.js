(function () {
    const boundaryUrl = new URL('../geojson/calapan-city-boundary.geojson', document.currentScript.src);
    const boundaryLayers = new WeakMap();
    let boundaryPromise = null;

    function loadBoundary() {
        if (!boundaryPromise) {
            boundaryPromise = fetch(boundaryUrl).then(function (response) {
                if (!response.ok) {
                    throw new Error(`Unable to load Calapan boundary data (${response.status}).`);
                }

                return response.json();
            });
        }

        return boundaryPromise;
    }

    function getFeature(boundary, type) {
        if (boundary.properties && boundary.properties.boundary_type === type) {
            return boundary;
        }

        throw new Error(`Calapan boundary data is missing the ${type} geometry.`);
    }

    function geometryContains(geometry, latitude, longitude) {
        let polygons;

        if (geometry.type === 'Polygon') {
            polygons = [geometry.coordinates];
        } else if (geometry.type === 'MultiPolygon') {
            polygons = geometry.coordinates;
        } else {
            throw new Error('Calapan boundary data contains an unsupported geometry.');
        }

        return polygons.some(function (rings) {
            if (!rings.length || !ringContains(rings[0], latitude, longitude)) {
                return false;
            }

            return !rings.slice(1).some(function (hole) {
                return ringContains(hole, latitude, longitude);
            });
        });
    }

    function ringContains(ring, latitude, longitude) {
        let inside = false;

        for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
            const [longitudeI, latitudeI] = ring[i];
            const [longitudeJ, latitudeJ] = ring[j];
            const crossProduct = (longitude - longitudeI) * (latitudeJ - latitudeI)
                - (latitude - latitudeI) * (longitudeJ - longitudeI);

            if (
                Math.abs(crossProduct) <= 1e-9
                && longitude >= Math.min(longitudeI, longitudeJ) - 1e-9
                && longitude <= Math.max(longitudeI, longitudeJ) + 1e-9
                && latitude >= Math.min(latitudeI, latitudeJ) - 1e-9
                && latitude <= Math.max(latitudeI, latitudeJ) + 1e-9
            ) {
                return true;
            }

            if (
                (latitudeI > latitude) !== (latitudeJ > latitude)
                && longitude < (longitudeJ - longitudeI) * (latitude - latitudeI) / (latitudeJ - latitudeI) + longitudeI
            ) {
                inside = !inside;
            }
        }

        return inside;
    }

    function drawGeometryPath(context, geometry, map, pixelRatio) {
        let polygons;

        if (geometry.type === 'Polygon') {
            polygons = [geometry.coordinates];
        } else if (geometry.type === 'MultiPolygon') {
            polygons = geometry.coordinates;
        } else {
            throw new Error('Calapan boundary data contains an unsupported geometry.');
        }

        context.beginPath();

        polygons.forEach(function (rings) {
            rings.forEach(function (ring) {
                ring.forEach(function (coordinate, index) {
                    const point = map.latLngToContainerPoint([coordinate[1], coordinate[0]]);
                    const x = point.x * pixelRatio;
                    const y = point.y * pixelRatio;

                    if (index === 0) {
                        context.moveTo(x, y);
                    } else {
                        context.lineTo(x, y);
                    }
                });

                context.closePath();
            });
        });
    }

    function createMask(geometry, map, width, height, pixelRatio) {
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;

        const context = canvas.getContext('2d');
        context.fillStyle = '#FFFFFF';
        drawGeometryPath(context, geometry, map, pixelRatio);
        context.fill('evenodd');

        return canvas;
    }

    function createBoundaryStroke(geometry, map, width, height, pixelRatio) {
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;

        const context = canvas.getContext('2d');
        context.strokeStyle = '#10B981';
        context.lineWidth = 3 * pixelRatio;
        context.lineJoin = 'round';
        context.lineCap = 'round';
        drawGeometryPath(context, geometry, map, pixelRatio);
        context.stroke();

        return canvas;
    }

    function drawOutsideTint(map, boundary, canvas) {
        const size = map.getSize();
        const pixelRatio = window.devicePixelRatio || 1;
        const width = Math.max(1, Math.round(size.x * pixelRatio));
        const height = Math.max(1, Math.round(size.y * pixelRatio));
        const geometry = boundary.geometry;
        const allowedMask = createMask(geometry, map, width, height, pixelRatio);

        canvas.width = width;
        canvas.height = height;
        canvas.style.width = `${size.x}px`;
        canvas.style.height = `${size.y}px`;

        const context = canvas.getContext('2d');
        context.fillStyle = 'rgba(239, 68, 68, 0.32)';
        context.fillRect(0, 0, width, height);
        context.globalCompositeOperation = 'destination-out';
        context.drawImage(allowedMask, 0, 0);
        context.globalCompositeOperation = 'source-over';

        context.drawImage(createBoundaryStroke(geometry, map, width, height, pixelRatio), 0, 0);
    }

    window.isCalapanLand = function (latlng, boundary) {
        getFeature(boundary, 'allowed_land');

        return geometryContains(boundary.geometry, latlng.lat, latlng.lng);
    };

    window.addCalapanBoundary = function (map) {
        return loadBoundary().then(function (boundary) {
            if (boundaryLayers.has(map)) {
                return boundary;
            }

            const canvas = document.createElement('canvas');
            canvas.setAttribute('aria-hidden', 'true');
            canvas.style.position = 'absolute';
            canvas.style.top = '0';
            canvas.style.left = '0';
            canvas.style.zIndex = '450';
            canvas.style.pointerEvents = 'none';
            map.getContainer().appendChild(canvas);

            let frame = null;
            const redraw = function () {
                if (frame !== null) {
                    return;
                }

                frame = window.requestAnimationFrame(function () {
                    frame = null;
                    drawOutsideTint(map, boundary, canvas);
                });
            };

            map.on('move zoom resize', redraw);
            map.attributionControl.addAttribution('&copy; OpenStreetMap contributors');
            boundaryLayers.set(map, canvas);
            redraw();

            return boundary;
        });
    };
})();
