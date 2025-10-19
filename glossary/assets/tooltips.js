class GlossaryTooltips {
    constructor() {
        this.init();
    }

    init() {
        this.attachTooltipEvents();
    }

    attachTooltipEvents() {
        const tooltips = document.querySelectorAll('.glossary-tooltip');
        
        tooltips.forEach(tooltip => {
            // События для десктопа
            tooltip.addEventListener('mouseenter', this.showTooltip.bind(this));
            tooltip.addEventListener('mouseleave', this.hideTooltip.bind(this));
            
            // События для мобильных устройств
            tooltip.addEventListener('touchstart', this.toggleTooltipMobile.bind(this));
        });

        // Закрытие тултипов при клике outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.glossary-tooltip')) {
                this.hideAllTooltips();
            }
        });
    }

    showTooltip(e) {
        this.hideAllTooltips();
        e.currentTarget.classList.add('active');
    }

    hideTooltip(e) {
        e.currentTarget.classList.remove('active');
    }

    toggleTooltipMobile(e) {
        e.preventDefault();
        const tooltip = e.currentTarget;
        
        if (tooltip.classList.contains('active')) {
            tooltip.classList.remove('active');
        } else {
            this.hideAllTooltips();
            tooltip.classList.add('active');
        }
    }

    hideAllTooltips() {
        const activeTooltips = document.querySelectorAll('.glossary-tooltip.active');
        activeTooltips.forEach(tooltip => {
            tooltip.classList.remove('active');
        });
    }
}

// Инициализация когда DOM загружен
document.addEventListener('DOMContentLoaded', () => {
    new GlossaryTooltips();
});