// Función para navegar a la URL especificada
function navigateTo(url) {
    window.location.href = url;
}

// Añadir efecto de ondas al hacer clic en los elementos del menú
document.addEventListener('DOMContentLoaded', function () {
    const menuItems = document.querySelectorAll('.menu-item');

    menuItems.forEach(item => {
        item.addEventListener('click', function (e) {
            // Crear el elemento de efecto de onda
            const ripple = document.createElement('span');
            ripple.classList.add('ripple-effect');

            // Posicionar el efecto donde se hizo clic
            const rect = item.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);

            ripple.style.width = ripple.style.height = `${size}px`;
            ripple.style.left = `${e.clientX - rect.left - size / 2}px`;
            ripple.style.top = `${e.clientY - rect.top - size / 2}px`;

            // Añadir el efecto al elemento
            item.appendChild(ripple);

            // Eliminar el efecto después de la animación
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });

    // Añadir efecto de hover aleatorio para los elementos del menú
    menuItems.forEach(item => {
        const iconContainer = item.querySelector('.icon-container');

        // Crear un observador de intersección para animar cuando el elemento es visible
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    iconContainer.style.animation = 'pulse 2s infinite';
                    // Tiempo aleatorio para el inicio de la animación
                    iconContainer.style.animationDelay = `${Math.random() * 2}s`;
                } else {
                    iconContainer.style.animation = 'none';
                }
            });
        }, {threshold: 0.1});

        observer.observe(item);
    });
});

// Añadir estilos para el efecto de ondas
const style = document.createElement('style');
style.textContent = `
    .ripple-effect {
        position: absolute;
        border-radius: 50%;
        background-color: rgba(255, 255, 255, 0.7);
        transform: scale(0);
        animation: ripple 0.6s linear;
        z-index: 0;
    }
    
    @keyframes ripple {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
    
    @keyframes pulse {
        0% {
            transform: scale(1);
        }
        50% {
            transform: scale(1.05);
        }
        100% {
            transform: scale(1);
        }
    }
`;
document.head.appendChild(style);
        