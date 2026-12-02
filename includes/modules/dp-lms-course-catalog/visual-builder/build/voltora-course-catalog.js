/******/ (() => { // webpackBootstrap
/******/ 	"use strict";

;// ./src/dp-lms-course-catalog/module.json
const module_namespaceObject = /*#__PURE__*/JSON.parse('{"name":"dp/lms-course-catalog","title":"Voltora Course Catalog","titles":"Voltora Course Catalogs","category":"module","moduleIcon":"dp/icon-lms-course-catalog","moduleClassName":"dp-lms-course-catalog","moduleOrderClassName":"dp_lms_course_catalog","attributes":{"module":{"type":"object","selector":"{{selector}}","default":{"meta":{"adminLabel":{"desktop":{"value":"Voltora Course Catalog"}}}},"settings":{"meta":{"adminLabel":{}},"decoration":{"layout":{},"background":{},"sizing":{},"spacing":{},"border":{},"boxShadow":{},"overflow":{},"disabledOn":{},"position":{},"zIndex":{}}}}},"settings":{"content":"auto","design":"auto","advanced":"auto"}}');
;// ./src/dp-lms-course-catalog/index.jsx
// External library dependencies driven exclusively via active window runtimes

// WordPress package dependencies.
const {
  addAction
} = window?.vendor?.wp?.hooks;

// Divi package dependencies.
const {
  // Renderer - HTML ModuleContainer
  ModuleContainer,
  // Renderer - Styles
  StyleContainer,
  // Renderer - Classnames
  elementClassnames
} = window?.divi?.module;
const {
  registerModule
} = window?.divi?.moduleLibrary;

// Module metadata that is used in both Frontend and Visual Builder.


/**
 * React function component for rendering module style.
 */
const ModuleStyles = ({
  attrs,
  elements,
  settings,
  orderClass,
  mode,
  state,
  noStyleTag
}) => /*#__PURE__*/React.createElement(StyleContainer, {
  mode: mode,
  state: state,
  noStyleTag: noStyleTag
}, elements.style({
  attrName: 'module',
  styleProps: {
    disabledOn: {
      disabledModuleVisibility: settings?.disabledModuleVisibility
    }
  }
}), elements.style({
  attrName: 'title'
}), elements.style({
  attrName: 'content'
}));

/**
 * React function component for registering module script data.
 */
const ModuleScriptData = ({
  elements
}) => /*#__PURE__*/React.createElement(React.Fragment, null, elements.scriptData({
  attrName: 'module'
}));

/**
 * Function for registering module classnames.
 */
const moduleClassnames = ({
  classnamesInstance,
  attrs
}) => {
  // Add element classnames.
  classnamesInstance.add(elementClassnames({
    attrs: attrs?.module?.decoration ?? {}
  }));
};

/**
 * Voltora Course Catalog Module Integration.
 */
const VoltoraCourseCatalog = {
  // Metadata that is used on Visual Builder and Frontend
  metadata: module_namespaceObject,
  // Layout renderer components.
  renderers: {
    // React Function Component for rendering module's output on layout area.
    edit: ({
      attrs,
      id,
      name,
      elements
    }) => /*#__PURE__*/React.createElement(ModuleContainer, {
      attrs: attrs,
      elements: elements,
      id: id,
      moduleClassName: "dp_lms_course_catalog",
      name: name,
      scriptDataComponent: ModuleScriptData,
      stylesComponent: ModuleStyles,
      classnamesFunction: moduleClassnames
    }, elements.styleComponents({
      attrName: 'module'
    }), /*#__PURE__*/React.createElement("div", {
      className: "dp-lms-marketplace-container et_pb_module_inner"
    }, /*#__PURE__*/React.createElement("div", {
      className: "dp-lms-marketplace-builder-placeholder"
    }, /*#__PURE__*/React.createElement("h3", null, "Voltora Course Catalog"), /*#__PURE__*/React.createElement("p", null, "Course catalog renders perfectly on the live frontend."))))
  }
};

// Module icon shown in the Divi 5 module inserter (icon map filter, per Elegant Themes' Divi 5 example modules).
const {
  addFilter
} = window?.vendor?.wp?.hooks;
const courseCatalogModuleIcon = {
  name: 'dp/icon-lms-course-catalog',
  viewBox: '0 0 16 16',
  // Module picker ignores the icon viewBox and uses 0 0 16 16 (ET issue #59 / PR #80).
  // Source art is 0 0 772.56 734.15; scale to fit 16 wide and center vertically.
  component: () => /*#__PURE__*/React.createElement("g", {
    transform: "scale(0.020710107564) translate(0, 19.2075)"
  }, /*#__PURE__*/React.createElement("path", {
    fill: "#333",
    d: "M723.92,490.54c4.62-2.19,7.86-5.76,11.92-8.9l36.72-28.33-187.36-84.8-12.69-5.75-30.49-14-38.53-17.69-9.81-4.51-29.28-13.45-142.93,27.37,26.41-81.04-40.96-18.98-66.49,46.73-111.88,79.03-80.5,56.45L0,456.51l144.24,63.4c3.06,1.34,4.66,1.58,4.66,4.84l-.14,76.79c-2.37,4.17-1.19,9.8,2.69,13.25,7.53,6.81,16.24,10.72,25.59,14.41,18.36,7.25,37.23,11.42,56.74,15.11l20.36,3.86,59.89,7.91,12.57.8,37.27,1.83,5.88.62c10.65.51,21.26.83,31.89.99l5.74-18.56c-44.12-.41-88.07-2.82-131.88-7.81-24.79-2.82-48.53-6.59-72.45-12.68-9.4-2.4-18.1-5.36-25.99-11.08-9.43-6.83,8.72-13.69,22.68-16.85,21.6-4.89,42.65-7.05,65.12-8.59,2.54-.18,5.13-.34,7.72-.5,24.23-1.48,50.65-2.22,77.2-2.3,25.73-.08,51.57.47,75.62,1.56l40.88-132.11c-1.08-.18-2.17-.35-3.28-.53-1.6-.26-3.22-.51-4.85-.77-25.63-4.03-55.91-8.08-72.06-8.74-.73-.02-1.47-.05-2.17-.07l-59.81-1.36-32.76,2.17c-42.98,2.84-89.87,11.49-125.07,36.96-4.82,3.49-9.04,6.07-12.66,12.25l-.63-15.6,4.09-5.94c29.87-30.61,75.1-43.67,116.95-49.05,36.59-4.7,72.55-5.17,109.78-2.96,28.01,1.66,56.56,5.26,84.59,11.21,1.5.32,3,.67,4.5,1,11.1,2.46,22.12,5.28,32.98,8.52,11.29,3.37,22.41,7.18,33.3,11.45,19.88,7.79,38.96,17.12,56.8,28.19,10.01,6.21,18.57,12.88,26.81,21.72l.4,16.34c-9.7-8.96-19.05-15.34-29.8-21.45-1.15-.66-2.32-1.29-3.48-1.92-17.02-9.23-38.76-18.1-60.58-25.46-23.16,40.96-46.23,81.77-67.09,118.68,33.23,2.86,67.31,7.22,99.21,13.65,13.7,2.76,46.74,10.35,41.1,19.42-2.66,4.27-7.44,7.11-11.7,8.28-29.75,8.18-70.13,11.66-101.73,13.14h-3.54c-2.75.11-5.69.21-8.75.31-14.15.44-31.08.73-46.07.88-.01.02-.02.04-.03.06-3.66,6.47-7.17,12.69-10.53,18.63,10.86-.06,23.57-.22,32.59-.48,34.92-1.01,68.61-2.71,102.69-8.66,13.74-2.4,26.71-4.62,40.09-8.97l11.99-3.9c7.56-3.45,15.36-6.78,20.46-13.57,4.64-5.08,4.64-11.51,1.28-16.46l.58-41.36,65.7-52.95c.44-.36.86-1.7,2.33-1.45l-.19,56.59c-.95.4-1.4,1.52-1.82,1.85-8.85,5.15-12.54,14.95-9.52,25.28,2.5,8.53,11.34,14.52,21.52,14.22,13.21-.4,21.47-13.31,18.7-25.77-1.51-6.78-5.51-12.53-12.68-14.41l-.16-2.24-.03-65.88c-.23-.73-.67-2.88.19-3.5,3.61-2.55,7.34-4.53,9.99-8.2Z"
  }), /*#__PURE__*/React.createElement("path", {
    fill: "#333",
    d: "M726.95,634.5l.29-19.52c-12.73,5.38-25.67,6.83-38.06.12l-5.61,95.27c-.49,8.31-2.18,15.56-1.25,23.78,12.22-18.78,25.62-34.17,44.91-24.95l.12-29.49.28-25.31c.03-2.57-1.5-5.03-.45-7.59,1.57-3.84-.28-8.2-.22-12.32Z"
  }), /*#__PURE__*/React.createElement("path", {
    fill: "#98ce00",
    d: "M430.76,641.71c9.52-16.84,19.99-35.36,31.09-55,.13-.23.25-.45.38-.67,20.87-36.91,43.94-77.72,67.09-118.68.03-.05.06-.1.08-.15,3.26-5.76,6.51-11.52,9.77-17.27-10.89-4.27-22.01-8.08-33.3-11.45-10.86-3.24-21.88-6.06-32.98-8.52l-6.63,21.42-40.88,132.11-.22.71-17.8,57.54-5.74,18.56-22.51,72.75s16.18-28.61,41.08-72.66c3.36-5.94,6.87-12.16,10.53-18.63.01-.02.02-.04.03-.06Z"
  }), /*#__PURE__*/React.createElement("path", {
    fill: "#98ce00",
    stroke: "#98ce00",
    strokeMiterlimit: "5.71",
    d: "M511.18,196.34c15.91-35.32,89.83-193.89,87.31-193.95-57.13-1.42-108.7-1.5-166.06-1.89l-21.88,66.61-62.68,192.35-26.41,81.04,142.93-27.37,34.22-6.55,13.24-2.54-8.37,27.04,38.53,17.69,30.49,14,12.69,5.75c55.15-97.56,99.77-176.49,99.79-176.52l17.02-30.79c-58.96,12.12-190.34,33.93-190.83,35.14Z"
  }))
};
addFilter('divi.iconLibrary.icon.map', 'dp/lms-course-catalog', icons => ({
  ...icons,
  [courseCatalogModuleIcon.name]: courseCatalogModuleIcon
}));

// Register module matching the exact Gutenberg block namespace standard
addAction('divi.moduleLibrary.registerModuleLibraryStore.after', 'dp/lms-course-catalog', () => {
  registerModule(VoltoraCourseCatalog.metadata, VoltoraCourseCatalog);
});
/******/ })()
;