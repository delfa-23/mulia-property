const median = (values) => {
    const sortedValues = [...values].sort((first, second) => first - second);
    const middle = Math.floor(sortedValues.length / 2);

    return sortedValues.length % 2 === 0
        ? (sortedValues[middle - 1] + sortedValues[middle]) / 2
        : sortedValues[middle];
};

const findLineCoordinates = (scores, start, end, minimumScore, maxGap = 2) => {
    const lines = [];
    let lineStart = null;
    let lineEnd = null;
    let total = 0;
    let count = 0;

    for (let coordinate = start; coordinate <= end; coordinate += 1) {
        if (scores[coordinate] >= minimumScore) {
            if (lineStart === null) {
                lineStart = coordinate;
            } else if (coordinate - lineEnd > maxGap + 1) {
                lines.push(total / count);
                lineStart = coordinate;
                total = 0;
                count = 0;
            }

            lineEnd = coordinate;
            total += coordinate;
            count += 1;
        } else if (lineStart !== null && coordinate - lineEnd > maxGap) {
            lines.push(total / count);
            lineStart = null;
            lineEnd = null;
            total = 0;
            count = 0;
        }
    }

    if (lineStart !== null) {
        lines.push(total / count);
    }

    return lines;
};

export function detectSiteplanLots(image) {
    const scale = Math.min(1, 1600 / Math.max(image.naturalWidth, image.naturalHeight));
    const width = Math.round(image.naturalWidth * scale);
    const height = Math.round(image.naturalHeight * scale);

    if (!width || !height) {
        throw new Error('Gambar siteplan belum selesai dimuat.');
    }

    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const context = canvas.getContext('2d', { willReadFrequently: true });

    if (!context) {
        throw new Error('Browser tidak mendukung pemindaian siteplan.');
    }

    context.drawImage(image, 0, 0, width, height);
    const pixels = context.getImageData(0, 0, width, height).data;
    const leftEdge = Math.floor(width * 0.01);
    const rightEdge = Math.ceil(width * 0.99);
    const topEdge = Math.floor(height * 0.01);
    const bottomEdge = Math.ceil(height * 0.99);
    const rowScores = new Uint32Array(height);
    const darkPixels = new Uint8Array(width * height);
    let maximumRowScore = 0;

    for (let y = topEdge; y < bottomEdge; y += 1) {
        let score = 0;

        for (let x = leftEdge; x < rightEdge; x += 1) {
            const pixelIndex = (y * width + x) * 4;
            const darkness = (pixels[pixelIndex] + pixels[pixelIndex + 1] + pixels[pixelIndex + 2]) / 3 < 190;

            if (darkness) {
                darkPixels[y * width + x] = 1;
                score += 1;
            }
        }

        rowScores[y] = score;
        maximumRowScore = Math.max(maximumRowScore, score);
    }

    const horizontalLines = findLineCoordinates(
        rowScores,
        topEdge,
        bottomEdge - 1,
        maximumRowScore * 0.58,
    );
    const rowHeights = horizontalLines
        .slice(1)
        .map((line, index) => line - horizontalLines[index])
        .filter((distance) => distance >= height * 0.02 && distance <= height * 0.2);

    if (rowHeights.length === 0) {
        return [];
    }

    const typicalRowHeight = median(rowHeights);
    const lotRows = horizontalLines.slice(1).reduce((rows, bottom, index) => {
        const top = horizontalLines[index];
        const rowHeight = bottom - top;

        if (rowHeight >= typicalRowHeight * 0.65 && rowHeight <= typicalRowHeight * 1.4) {
            rows.push({ top, bottom, height: rowHeight });
        }

        return rows;
    }, []);
    const rowLines = lotRows.map((row) => {
        const columnScores = new Uint32Array(width);

        for (let y = Math.ceil(row.top + 1); y < row.bottom - 1; y += 1) {
            for (let x = leftEdge; x < rightEdge; x += 1) {
                if (darkPixels[y * width + x]) {
                    columnScores[x] += 1;
                }
            }
        }

        return {
            ...row,
            columns: findLineCoordinates(
                columnScores,
                leftEdge,
                rightEdge - 1,
                row.height * 0.55,
            ),
        };
    });
    const columnWidths = rowLines.flatMap((row) => row.columns
        .slice(1)
        .map((line, index) => line - row.columns[index])
        .filter((distance) => distance >= width * 0.01 && distance <= width * 0.08));

    if (columnWidths.length === 0) {
        return [];
    }

    const typicalColumnWidth = median(columnWidths);
    const candidates = [];

    rowLines.forEach((row) => {
        for (let index = 1; index < row.columns.length; index += 1) {
            const left = row.columns[index - 1];
            const right = row.columns[index];
            const cellWidth = right - left;

            if (cellWidth < typicalColumnWidth * 0.65 || cellWidth > typicalColumnWidth * 1.4) {
                continue;
            }

            let contentPixels = 0;
            let contentArea = 0;

            for (let y = Math.ceil(row.top + 2); y < row.bottom - 2; y += 1) {
                for (let x = Math.ceil(left + 2); x < right - 2; x += 1) {
                    contentArea += 1;

                    if (darkPixels[y * width + x]) {
                        contentPixels += 1;
                    }
                }
            }

            if (contentArea === 0 || contentPixels / contentArea < 0.003) {
                continue;
            }

            candidates.push({
                left: Number(((left / width) * 100).toFixed(2)),
                top: Number(((row.top / height) * 100).toFixed(2)),
                width: Number((cellWidth / width * 100).toFixed(2)),
                height: Number((row.height / height * 100).toFixed(2)),
            });
        }
    });

    return candidates;
}
