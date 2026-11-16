/******/ (() => { // webpackBootstrap
/******/ 	"use strict";

// UNUSED EXPORTS: default

;// ./src/dp-lms-welcome/module.json
const module_namespaceObject = /*#__PURE__*/JSON.parse('{"name":"dp/lms-welcome","title":"Voltora Onboarding Welcome","titles":"Voltora Onboarding Welcomes","category":"module","moduleClassName":"dp_lms_welcome","moduleOrderClassName":"dp_lms_welcome","attributes":{"module":{"type":"object","selector":"{{selector}}"},"title":{"type":"object","selector":"{{selector}} .dp-lms-welcome-title"},"content":{"type":"object","selector":"{{selector}} .dp-lms-welcome-salutation, {{selector}} .dp-lms-welcome-instruction p"}},"settings":{"content":"auto","design":"auto","advanced":"auto"}}');
;// ./src/dp-lms-welcome/index.jsx
// External dependencies from window globals (Divi 5 pattern)
const {
  addAction
} = window?.vendor?.wp?.hooks;

// Divi dependencies
const {
  ModuleContainer,
  StyleContainer,
  elementClassnames
} = window?.divi?.module;
const {
  registerModule
} = window?.divi?.moduleLibrary;

// Module metadata


/**
 * Module styles component
 */
const ModuleStyles = ({
  elements,
  mode,
  state,
  noStyleTag
}) => /*#__PURE__*/React.createElement(StyleContainer, {
  mode: mode,
  state: state,
  noStyleTag: noStyleTag
}, elements.style({
  attrName: 'module'
}), elements.style({
  attrName: 'title'
}), elements.style({
  attrName: 'content'
}));

/**
 * Module script data component
 */
const ModuleScriptData = ({
  elements
}) => /*#__PURE__*/React.createElement(React.Fragment, null, elements.scriptData({
  attrName: 'module'
}));

/**
 * Module classnames function
 */
const moduleClassnames = ({
  classnamesInstance,
  attrs
}) => {
  classnamesInstance.add(elementClassnames({
    attrs: attrs?.module?.decoration ?? {}
  }));
};

/**
 * Edit renderer – simple placeholder (no hooks, no side effects)
 */
const WelcomeModuleEdit = ({
  attrs,
  elements,
  id,
  name
}) => /*#__PURE__*/React.createElement(ModuleContainer, {
  attrs: attrs,
  elements: elements,
  id: id,
  moduleClassName: "dp_lms_welcome",
  name: name,
  scriptDataComponent: ModuleScriptData,
  stylesComponent: ModuleStyles,
  classnamesFunction: moduleClassnames
}, elements.styleComponents({
  attrName: 'module'
}), /*#__PURE__*/React.createElement("div", {
  className: "dp-lms-welcome-builder-placeholder",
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
}, "Voltora Onboarding Welcome"), /*#__PURE__*/React.createElement("p", {
  style: {
    margin: '0',
    color: '#666',
    fontSize: '15px'
  }
}, "The Welcome module will be displayed beautifully on the live frontend.")));

/**
 * Module definition – matches official pattern
 */
const VoltoraWelcome = {
  metadata: module_namespaceObject,
  renderers: {
    edit: WelcomeModuleEdit
  }
};

// Register module
addAction('divi.moduleLibrary.registerModuleLibraryStore.after', 'dp/lms-welcome', () => {
  registerModule(VoltoraWelcome.metadata, VoltoraWelcome);
});
/* harmony default export */ const dp_lms_welcome = ((/* unused pure expression or super */ null && (VoltoraWelcome)));
/******/ })()
;