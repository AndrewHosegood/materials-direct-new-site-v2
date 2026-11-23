const gulp = require("gulp");
const sass = require("gulp-sass")(require("sass"));
const cleanCSS = require("gulp-clean-css");
const uglify = require("gulp-uglify");
const rename = require("gulp-rename");
const header = require("gulp-header");
const concat = require("gulp-concat");
const sourcemaps = require("gulp-sourcemaps");
const fs = require("fs");
const path = require("path");

// ---------------------------
// TO RUN
// ---------------------------
//
// Front-end:
// npx gulp
// npx gulp styles
// npx gulp scripts
// npx gulp watch
// npx gulp build
//
// Admin:
// npx gulp adminStyles
// npx gulp adminScripts
// npx gulp adminWatch
// npx gulp adminBuild
//
// ---------------------------
// CONFIGURATION
// ---------------------------

// Paths
const paths = {

    // Existing front-end pipeline
    styles: {
        src: "src/stylesheets/main.scss",
        dest: "css"
    },

    scripts: {
        src: "src/scripts/javascript.js",
        dest: "js"
    },

    // New admin pipeline
    adminStyles: {
        src: "src/admin/stylesheets/admin.scss",
        dest: "css"
    },

    adminScripts: {
        src: "src/admin/scripts/admin.js",
        dest: "js"
    }
};

// Environment: dev vs prod
const isProduction = process.env.NODE_ENV === "production";

// ---------------------------
// HELPERS
// ---------------------------

// ---------------------------
// EXISTING FRONT-END TASKS
// ---------------------------

// Compile front-end SCSS -> CSS
function styles() {

    let pipeline = gulp.src(paths.styles.src);

    if (!isProduction) {
        pipeline = pipeline.pipe(sourcemaps.init());
    }

    pipeline = pipeline
        .pipe(sass().on("error", sass.logError))
        .pipe(cleanCSS({ compatibility: "ie11" }))
        .pipe(rename("main.css"));

    if (!isProduction) {
        pipeline = pipeline.pipe(sourcemaps.write("./"));
    }

    return pipeline.pipe(gulp.dest(paths.styles.dest));
}

// Minify front-end JS
function scripts() {

    let pipeline = gulp.src(paths.scripts.src);

    if (!isProduction) {
        pipeline = pipeline.pipe(sourcemaps.init());
    }

    pipeline = pipeline
        .pipe(concat("scripts.js"))
        .pipe(uglify());

    if (!isProduction) {
        pipeline = pipeline.pipe(sourcemaps.write("./"));
    }

    return pipeline.pipe(gulp.dest(paths.scripts.dest));
}

// Watch front-end files
function watchFiles() {

    gulp.watch("src/stylesheets/**/*.scss", styles);
    gulp.watch("src/scripts/**/*.js", scripts);

}

// ---------------------------
// NEW ADMIN TASKS
// ---------------------------

// Compile admin SCSS -> admin-custom.css
function adminStyles() {

    let pipeline = gulp.src(paths.adminStyles.src);

    if (!isProduction) {
        pipeline = pipeline.pipe(sourcemaps.init());
    }

    pipeline = pipeline
        .pipe(sass().on("error", sass.logError))
        .pipe(cleanCSS({ compatibility: "ie11" }))
        .pipe(rename("admin-custom.css"));

    if (!isProduction) {
        pipeline = pipeline.pipe(sourcemaps.write("./"));
    }

    return pipeline.pipe(gulp.dest(paths.adminStyles.dest));
}

// Minify admin JS -> admin-js.js
function adminScripts() {

    let pipeline = gulp.src(paths.adminScripts.src);

    if (!isProduction) {
        pipeline = pipeline.pipe(sourcemaps.init());
    }

    pipeline = pipeline
        .pipe(concat("admin-js.js"))
        .pipe(uglify());

    if (!isProduction) {
        pipeline = pipeline.pipe(sourcemaps.write("./"));
    }

    return pipeline.pipe(gulp.dest(paths.adminScripts.dest));
}

// Watch admin files only
function adminWatch() {

    gulp.watch("src/admin/stylesheets/**/*.scss", adminStyles);
    gulp.watch("src/admin/scripts/**/*.js", adminScripts);

}

// ---------------------------
// EXPORTS
// ---------------------------

// Existing front-end tasks
exports.styles = styles;
exports.scripts = scripts;
exports.watch = watchFiles;

// New admin tasks
exports.adminStyles = adminStyles;
exports.adminScripts = adminScripts;
exports.adminWatch = adminWatch;

// Default: existing front-end workflow
exports.default = gulp.series(styles, scripts, watchFiles);

// Existing production build
exports.build = (done) => {

    process.env.NODE_ENV = "production";

    return gulp.series(styles, scripts)(done);

};

// New independent admin build
exports.adminBuild = (done) => {

    process.env.NODE_ENV = "production";

    return gulp.series(adminStyles, adminScripts)(done);

};