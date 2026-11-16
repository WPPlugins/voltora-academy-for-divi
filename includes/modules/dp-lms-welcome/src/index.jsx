// External dependencies from window globals (Divi 5 pattern)
const { addAction } = window?.vendor?.wp?.hooks;

// Divi dependencies
const {
  ModuleContainer,
  StyleContainer,
  elementClassnames,
} = window?.divi?.module;

const { registerModule } = window?.divi?.moduleLibrary;

// Module metadata
import metadata from './module.json';

/**
 * Module styles component
 */
const ModuleStyles = ({ elements, mode, state, noStyleTag }) => (
  <StyleContainer mode={mode} state={state} noStyleTag={noStyleTag}>
    {elements.style({ attrName: 'module' })}
    {elements.style({ attrName: 'title' })}
    {elements.style({ attrName: 'content' })}
  </StyleContainer>
);

/**
 * Module script data component
 */
const ModuleScriptData = ({ elements }) => (
  <React.Fragment>
    {elements.scriptData({ attrName: 'module' })}
  </React.Fragment>
);

/**
 * Module classnames function
 */
const moduleClassnames = ({ classnamesInstance, attrs }) => {
  classnamesInstance.add(
    elementClassnames({
      attrs: attrs?.module?.decoration ?? {},
    })
  );
};

/**
 * Edit renderer – simple placeholder (no hooks, no side effects)
 */
const WelcomeModuleEdit = ({ attrs, elements, id, name }) => (
  <ModuleContainer
    attrs={attrs}
    elements={elements}
    id={id}
    moduleClassName="dp_lms_welcome"
    name={name}
    scriptDataComponent={ModuleScriptData}
    stylesComponent={ModuleStyles}
    classnamesFunction={moduleClassnames}
  >
    {elements.styleComponents({ attrName: 'module' })}
    <div className="dp-lms-welcome-builder-placeholder">
      <h3>Voltora Onboarding Welcome</h3>
      <p>
        The Welcome module will be displayed beautifully on the live frontend.
      </p>
    </div>
  </ModuleContainer>
);

/**
 * Module definition – matches official pattern
 */
const VoltoraWelcome = {
  metadata,
  renderers: {
    edit: WelcomeModuleEdit,
  },
};

// Register module
addAction('divi.moduleLibrary.registerModuleLibraryStore.after', 'dp/lms-welcome', () => {
  registerModule(VoltoraWelcome.metadata, VoltoraWelcome);
});

export default VoltoraWelcome;