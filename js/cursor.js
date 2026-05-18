if (window.matchMedia("(hover: hover)").matches) {

    const cursor = document.querySelector(".custom-cursor");

    let mouseX = window.innerWidth / 2;
    let mouseY = window.innerHeight / 2;

    let currentX = mouseX;
    let currentY = mouseY;

    // Higher = follows closer
    const speed = 0.22;

    document.addEventListener("mousemove", (e) => {

        mouseX = e.clientX;
        mouseY = e.clientY;

        // Element under mouse
        const hoveredEl = document.elementFromPoint(mouseX, mouseY);

        if (hoveredEl) {

            const style = window.getComputedStyle(hoveredEl);

            if (style.cursor === "pointer") {
                cursor.classList.add("cursor-hover");
            } else {
                cursor.classList.remove("cursor-hover");
            }
        }
        
    });

    function animateCursor() {

        currentX += (mouseX - currentX) * speed;
        currentY += (mouseY - currentY) * speed;

        cursor.style.transform = `
            translate3d(${currentX}px, ${currentY}px, 0)
            translate(-50%, -50%)
        `;

        requestAnimationFrame(animateCursor);
    }

    animateCursor();
}