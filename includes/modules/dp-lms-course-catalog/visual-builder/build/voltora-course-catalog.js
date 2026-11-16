/******/ (() => { // webpackBootstrap
/******/ 	"use strict";

;// ./src/dp-lms-course-catalog/module.json
const module_namespaceObject = /*#__PURE__*/JSON.parse('{"name":"dp/lms-course-catalog","title":"Voltora Course Catalog","titles":"Voltora Course Catalogs","category":"module","moduleClassName":"dp-lms-course-catalog","moduleOrderClassName":"dp_lms_course_catalog","attributes":{"module":{"type":"object","selector":"{{selector}}","default":{"meta":{"adminLabel":{"desktop":{"value":"Voltora Course Catalog"}}}},"settings":{"meta":{"adminLabel":{}},"decoration":{"layout":{},"background":{},"sizing":{},"spacing":{},"border":{},"boxShadow":{},"overflow":{},"disabledOn":{},"position":{},"zIndex":{}}}}},"settings":{"content":"auto","design":"auto","advanced":"auto"}}');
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
      className: "dp-lms-marketplace-builder-placeholder",
      style: {
        padding: '40px 20px',
        textAlign: 'center',
        border: '3px dashed #00c853',
        borderRadius: '8px',
        backgroundColor: 'rgba(0, 200, 83, 0.05)'
      }
    }, /*#__PURE__*/React.createElement("h3", {
      style: {
        color: '#00c853',
        margin: '0 0 12px 0'
      }
    }, "Voltora Course Catalog"), /*#__PURE__*/React.createElement("p", {
      style: {
        margin: '0',
        color: '#666',
        fontSize: '15px'
      }
    }, "Course catalog renders perfectly on the live frontend."))))
  }
};

// Register module matching the exact Gutenberg block namespace standard
addAction('divi.moduleLibrary.registerModuleLibraryStore.after', 'dp/lms-course-catalog', () => {
  registerModule(VoltoraCourseCatalog.metadata, VoltoraCourseCatalog);
});
/******/ })()
;