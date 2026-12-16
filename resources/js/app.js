import './course-api.js';
import {initMcpDemo} from './mcp-demo.js';

const mcpDemo = document.querySelector('[data-mcp-demo]');
if (mcpDemo) initMcpDemo(mcpDemo);
