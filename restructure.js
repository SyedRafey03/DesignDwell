const fs = require('fs');
const path = require('path');

const rootDir = process.cwd();
const imgDir = path.join(rootDir, 'img');
const pagesDir = path.join(rootDir, 'pages');
const phpDir = path.join(rootDir, 'php');

const htmlPages = [
    "about.html", "cart.html", "contact.html", "design.html",
    "design1.html", "design2.html", "esitmator.html", "portfoilo.html", "style-quiz.html"
];

const phpPages = [
    "config.php", "contact.php", "save_estimate.php", "save_order.php", "view_messages.php"
];

// Ensure dirs
if (!fs.existsSync(pagesDir)) fs.mkdirSync(pagesDir);
if (!fs.existsSync(phpDir)) fs.mkdirSync(phpDir);
if (!fs.existsSync(imgDir)) fs.mkdirSync(imgDir);

const allFiles = fs.readdirSync(rootDir);
const moveImages = allFiles.filter(f => {
    const ext = path.extname(f).toLowerCase();
    return ['.jpg', '.png', '.webp', '.avif'].includes(ext) && fs.statSync(path.join(rootDir, f)).isFile();
});

// 1. Move images
console.log('Moving images...');
for (const file of moveImages) {
    const oldPath = path.join(rootDir, file);
    const newPath = path.join(imgDir, file);
    fs.renameSync(oldPath, newPath);
    console.log(`Moved ${file} to img/`);
}

// 2. Read index.html BEFORE moving other htmls so we know the state
let indexHtml = '';
if (fs.existsSync(path.join(rootDir, 'index.html'))) {
    indexHtml = fs.readFileSync(path.join(rootDir, 'index.html'), 'utf-8');
}

// Prepare file processing for pages and php
for (const file of htmlPages) {
    const oldPath = path.join(rootDir, file);
    if (!fs.existsSync(oldPath)) continue;
    let content = fs.readFileSync(oldPath, 'utf-8');

    // Rewrite URLs for pages
    // Styles/Scripts/Fonts/Images mapping (href/src):
    content = content.replace(/(href|src)=["'](?:(?:\.\/)?)(css|js|fonts|img)\//g, '$1="../$2/');
    
    // For moved images that were just in root (e.g. src="wall.jpg" or url('wall.jpg'))
    for (const img of moveImages) {
        let regex = new RegExp(`(href|src)=["']${img}["']`, 'g');
        content = content.replace(regex, `$1="../img/${img}"`);
        
        let urlRegex = new RegExp(`url\\(['"]?${img}['"]?\\)`, 'g');
        content = content.replace(urlRegex, `url('../img/${img}')`);
    }
    // Form action to php
    for (const phpFile of phpPages) {
        const regex = new RegExp(`action=["']${phpFile}["']`, 'g');
        content = content.replace(regex, `action="../php/${phpFile}"`);
    }

    // CSS url() replacements for external resources
    content = content.replace(/url\(['"]?(css|js|fonts|img)\//g, 'url(\'../$1/');
    // Link to index
    content = content.replace(/href=["']index\.html(?:#.*)?["']/g, 'href="../index.html"');
    content = content.replace(/href=["']#page-top["']/g, 'href="../index.html#page-top"'); // Special case for brand link back to index if needed

    // Save to pages/
    fs.writeFileSync(path.join(pagesDir, file), content);
    fs.unlinkSync(oldPath);
    console.log(`Processed and moved ${file} to pages/`);
}

for (const file of phpPages) {
    const oldPath = path.join(rootDir, file);
    if (!fs.existsSync(oldPath)) continue;
    let content = fs.readFileSync(oldPath, 'utf-8');

    // Quick redirect fix natively header("Location: index.html") etc.
    content = content.replace(/Location:\s+index\.html/ig, 'Location: ../index.html');
    for (const page of htmlPages) {
        content = content.replace(new RegExp(`Location:\\s+${page}`, 'ig'), `Location: ../pages/${page}`);
    }

    fs.writeFileSync(path.join(phpDir, file), content);
    fs.unlinkSync(oldPath);
    console.log(`Processed and moved ${file} to php/`);
}

// Process index.html at root
if (indexHtml) {
    let content = indexHtml;
    // Moved images
    for (const img of moveImages) {
        const regex = new RegExp(`(href|src)=["']${img}["']`, 'g');
        content = content.replace(regex, `$1="img/${img}"`);
        
        let urlRegex = new RegExp(`url\\(['"]?${img}['"]?\\)`, 'g');
        content = content.replace(urlRegex, `url('img/${img}')`);
    }
    // HTML pages
    for (const page of htmlPages) {
        const regex = new RegExp(`href=["']${page}["']`, 'g');
        content = content.replace(regex, `href="pages/${page}"`);
    }
    // PHP forms
    for (const phpFile of phpPages) {
        const regex = new RegExp(`action=["']${phpFile}["']`, 'g');
        content = content.replace(regex, `action="php/${phpFile}"`);
    }

    fs.writeFileSync(path.join(rootDir, 'index.html'), content);
    console.log('Processed index.html');
}

console.log('Done!');
