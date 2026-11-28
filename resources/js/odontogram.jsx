import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { Odontogram } from 'react-odontogram';
import 'react-odontogram/style.css';

const quadrants = {
    Q1: ['11','12','13','14','15','16','17','18'],
    Q2: ['21','22','23','24','25','26','27','28'],
    Q3: ['31','32','33','34','35','36','37','38'],
    Q4: ['41','42','43','44','45','46','47','48'],
};

const teethForTarget = finding => {
    if (finding.targetType === 'tooth') return [finding.targetCode];
    if (finding.targetType === 'quadrant') return quadrants[finding.targetCode] || [];
    if (finding.targetType === 'arch') {
        return finding.targetCode === 'upper'
            ? [...quadrants.Q1, ...quadrants.Q2]
            : [...quadrants.Q3, ...quadrants.Q4];
    }
    if (finding.targetType === 'full_mouth') return Object.values(quadrants).flat();
    return [];
};

const conditionGroups = findings => {
    const groups = new Map();
    findings.forEach(finding => {
        const key = `${finding.label}|${finding.color}`;
        if (!groups.has(key)) {
            groups.set(key, {
                label: finding.label,
                fillColor: finding.color,
                outlineColor: finding.color,
                teeth: [],
            });
        }
        const group = groups.get(key);
        teethForTarget(finding).forEach(tooth => group.teeth.push(`teeth-${tooth}`));
    });
    return [...groups.values()].map(group => ({ ...group, teeth: [...new Set(group.teeth)] }));
};

function MedicalOdontogram({ element }) {
    const componentId = element.dataset.componentId;
    const chartRef = useRef(null);
    const [view, setView] = useState('full');
    const [toothLabels, setToothLabels] = useState([]);
    const [findings, setFindings] = useState(() => {
        try { return JSON.parse(element.dataset.findings || '[]'); } catch (_) { return []; }
    });
    const [preset, setPreset] = useState([]);
    const [presetVersion, setPresetVersion] = useState(0);

    useEffect(() => {
        const updateView = event => {
            if (event.detail?.componentId === componentId) setView(event.detail.arch || 'upper');
        };
        const updatePreset = event => {
            if (event.detail?.componentId !== componentId) return;
            setPreset((event.detail.teeth || []).map(tooth => `teeth-${tooth}`));
            setPresetVersion(version => version + 1);
        };
        const updateFindings = event => {
            if (event.detail?.componentId === componentId) setFindings(event.detail.findings || []);
        };
        window.addEventListener('odontogram-view', updateView);
        window.addEventListener('odontogram-preset', updatePreset);
        window.addEventListener('odontogram-findings-updated', updateFindings);
        return () => {
            window.removeEventListener('odontogram-view', updateView);
            window.removeEventListener('odontogram-preset', updatePreset);
            window.removeEventListener('odontogram-findings-updated', updateFindings);
        };
    }, [componentId]);

    const conditions = useMemo(() => conditionGroups(findings), [findings]);

    const positionToothLabels = useCallback(() => {
        const chart = chartRef.current;
        if (!chart) return;

        const chartRect = chart.getBoundingClientRect();
        const svgRect = chart.querySelector('svg')?.getBoundingClientRect();
        if (!svgRect) return;
        const archCenter = {
            x: svgRect.left + (svgRect.width / 2),
            y: svgRect.top + (svgRect.height / 2),
        };
        const labels = [...chart.querySelectorAll('svg g[role="option"]')].map(tooth => {
            const match = tooth.getAttribute('class')?.match(/teeth-([1-4][1-8])/);
            if (!match) return null;

            const number = match[1];
            const rect = tooth.getBoundingClientRect();
            const toothCenter = {
                x: rect.left + (rect.width / 2),
                y: rect.top + (rect.height / 2),
            };
            const vector = {
                x: toothCenter.x - archCenter.x,
                y: toothCenter.y - archCenter.y,
            };
            const length = Math.hypot(vector.x, vector.y) || 1;
            const distance = (Math.max(rect.width, rect.height) / 2) + 12;

            return {
                number,
                left: toothCenter.x - chartRect.left + ((vector.x / length) * distance),
                top: toothCenter.y - chartRect.top + ((vector.y / length) * distance),
            };
        }).filter(Boolean);

        setToothLabels(labels);
    }, []);

    useEffect(() => {
        const frame = window.requestAnimationFrame(positionToothLabels);
        const observer = typeof ResizeObserver !== 'undefined'
            ? new ResizeObserver(positionToothLabels)
            : null;
        if (chartRef.current) observer?.observe(chartRef.current);
        window.addEventListener('resize', positionToothLabels);

        return () => {
            window.cancelAnimationFrame(frame);
            observer?.disconnect();
            window.removeEventListener('resize', positionToothLabels);
        };
    }, [view, presetVersion, findings, positionToothLabels]);

    return (
        <div ref={chartRef} className="medical-odontogram-arc">
            <Odontogram
                key={presetVersion}
                layout="circle"
                showHalf={view}
                defaultSelected={preset}
                notation="FDI"
                showTooltip={false}
                teethConditions={conditions}
                colors={{ darkBlue: '#1e3a8a', baseBlue: '#64748b', lightBlue: '#bfdbfe' }}
                onChange={selected => window.dispatchEvent(new CustomEvent('odontogram-selection-change', {
                    detail: {
                        componentId,
                        teeth: selected.map(tooth => tooth.notations.fdi),
                    },
                }))}
            />
            <div className="medical-tooth-labels" aria-hidden="true">
                {toothLabels.map(label => (
                    <span
                        key={label.number}
                        className="medical-tooth-number"
                        style={{ left: label.left, top: label.top }}
                    >
                        {label.number}
                    </span>
                ))}
            </div>
        </div>
    );
}

const roots = new Map();

const mountCharts = scope => {
    const candidates = [];
    if (scope instanceof Element && scope.matches('[data-odontogram]')) candidates.push(scope);
    scope.querySelectorAll?.('[data-odontogram]').forEach(element => candidates.push(element));
    candidates.forEach(element => {
        if (roots.has(element)) return;
        const root = createRoot(element);
        roots.set(element, root);
        root.render(<MedicalOdontogram element={element} />);
    });
};

const unmountCharts = scope => {
    roots.forEach((root, element) => {
        if (scope === element || scope.contains?.(element)) {
            root.unmount();
            roots.delete(element);
        }
    });
};

mountCharts(document);
new MutationObserver(records => records.forEach(record => {
    record.addedNodes.forEach(node => { if (node instanceof Element) mountCharts(node); });
    record.removedNodes.forEach(node => { if (node instanceof Element) unmountCharts(node); });
})).observe(document.body, { childList: true, subtree: true });
